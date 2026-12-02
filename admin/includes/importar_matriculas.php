<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Importacao de matriculas via planilha Excel (.xlsx)
 * ----------------------------------------------------------------
 * Leitor minimo de OOXML (ZipArchive + SimpleXML, sem bibliotecas externas)
 * e atualizacao da tabela de funcionarios usando a coluna MATRICULA como chave.
 */

if (!defined('GREEN_ADMIN')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Limite de linhas aceitas por planilha (protecao contra arquivos gigantes). */
const IMPORTAR_MATRICULAS_MAX_LINHAS = 20000;

// ---------------------------------------------------------------------
// Leitura do .xlsx
// ---------------------------------------------------------------------

/**
 * Le a primeira planilha do arquivo .xlsx.
 *
 * @return array<int, array<int, string>> Linhas => colunas (indice 0 = coluna A)
 * @throws RuntimeException
 */
function xlsx_ler_linhas(string $caminho): array
{
    if (!is_file($caminho)) {
        throw new RuntimeException('Arquivo não encontrado.');
    }
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('A extensão ZIP do PHP não está habilitada no servidor.');
    }

    $zip = new ZipArchive();
    if ($zip->open($caminho) !== true) {
        throw new RuntimeException('Não foi possível abrir o arquivo. Envie um arquivo .xlsx válido.');
    }

    $shared   = xlsx_shared_strings($zip);
    $planilha = xlsx_conteudo_planilha($zip);
    $zip->close();

    if ($planilha === null) {
        throw new RuntimeException('Nenhuma planilha encontrada no arquivo .xlsx.');
    }

    $xml = @simplexml_load_string($planilha);
    if ($xml === false) {
        throw new RuntimeException('Não foi possível interpretar a planilha enviada.');
    }

    $linhas = [];
    foreach ($xml->sheetData->row as $row) {
        $celulas = [];
        foreach ($row->c as $c) {
            $celulas[xlsx_coluna_indice((string) $c['r'])] = xlsx_valor_celula($c, $shared);
        }
        if ($celulas === []) {
            continue;
        }
        if (count($linhas) >= IMPORTAR_MATRICULAS_MAX_LINHAS) {
            throw new RuntimeException('A planilha excede o limite de ' . IMPORTAR_MATRICULAS_MAX_LINHAS . ' linhas.');
        }
        $totalColunas = max(array_keys($celulas)) + 1;
        $linhas[] = array_replace(array_fill(0, $totalColunas, ''), $celulas);
    }

    return $linhas;
}

/** @return array<int, string> */
function xlsx_shared_strings(ZipArchive $zip): array
{
    $conteudo = $zip->getFromName('xl/sharedStrings.xml');
    if ($conteudo === false) {
        return [];
    }
    $xml = @simplexml_load_string($conteudo);
    if ($xml === false) {
        return [];
    }
    $textos = [];
    foreach ($xml->si as $si) {
        $textos[] = xlsx_texto($si);
    }
    return $textos;
}

/** Concatena o texto de um no (<t> ou varios <r><t>). */
function xlsx_texto(SimpleXMLElement $no): string
{
    if (isset($no->t)) {
        return (string) $no->t;
    }
    $texto = '';
    foreach ($no->r as $r) {
        $texto .= (string) $r->t;
    }
    return $texto;
}

/** Localiza o XML da primeira aba da pasta de trabalho. */
function xlsx_conteudo_planilha(ZipArchive $zip): ?string
{
    $workbook = $zip->getFromName('xl/workbook.xml');
    if ($workbook !== false) {
        $wb = @simplexml_load_string($workbook);
        if ($wb !== false) {
            $relId = '';
            foreach ($wb->sheets->sheet as $sheet) {
                $attrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $relId = (string) ($attrs['id'] ?? '');
                break;
            }
            if ($relId !== '') {
                $destino = xlsx_destino_relacao($zip, $relId);
                if ($destino !== null) {
                    $conteudo = $zip->getFromName($destino);
                    if ($conteudo !== false) {
                        return $conteudo;
                    }
                }
            }
        }
    }

    $direto = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($direto !== false) {
        return $direto;
    }
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $nome = (string) $zip->getNameIndex($i);
        if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $nome)) {
            $conteudo = $zip->getFromName($nome);
            if ($conteudo !== false) {
                return $conteudo;
            }
        }
    }
    return null;
}

/** Resolve o caminho interno da planilha a partir do Id da relacao. */
function xlsx_destino_relacao(ZipArchive $zip, string $relId): ?string
{
    $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($rels === false) {
        return null;
    }
    $xml = @simplexml_load_string($rels);
    if ($xml === false) {
        return null;
    }
    foreach ($xml->Relationship as $rel) {
        if ((string) $rel['Id'] !== $relId) {
            continue;
        }
        $alvo = ltrim((string) $rel['Target'], '/');
        if (strpos($alvo, 'xl/') !== 0) {
            $alvo = 'xl/' . $alvo;
        }
        return $alvo;
    }
    return null;
}

/** Converte a referencia da celula (ex.: "AB12") no indice da coluna (A=0). */
function xlsx_coluna_indice(string $referencia): int
{
    if (!preg_match('/^([A-Z]+)/i', $referencia, $m)) {
        return 0;
    }
    $letras = strtoupper($m[1]);
    $indice = 0;
    for ($i = 0, $len = strlen($letras); $i < $len; $i++) {
        $indice = ($indice * 26) + (ord($letras[$i]) - 64);
    }
    return $indice - 1;
}

/** Valor textual de uma celula (resolve texto compartilhado). */
function xlsx_valor_celula(SimpleXMLElement $celula, array $shared): string
{
    $tipo = (string) $celula['t'];
    if ($tipo === 'inlineStr') {
        return trim(isset($celula->is) ? xlsx_texto($celula->is) : '');
    }
    if (!isset($celula->v)) {
        return '';
    }
    $valor = (string) $celula->v;
    if ($tipo === 's') {
        return (string) ($shared[(int) $valor] ?? '');
    }
    if ($tipo === 'b') {
        return $valor === '1' ? '1' : '0';
    }
    return trim($valor);
}

/**
 * Converte o conteudo da coluna de data para o formato Y-m-d.
 * Aceita o serial do Excel (ex.: 25788) ou textos como 08/08/1970.
 */
function xlsx_para_data(string $valor): ?string
{
    $valor = trim($valor);
    if ($valor === '') {
        return null;
    }

    if (is_numeric($valor) && (float) $valor > 0) {
        // Epoch do Excel: 1899-12-30 (25569 = 1899-12-30 -> 1970-01-01)
        $dias = (int) floor((float) $valor) - 25569;
        $data = gmdate('Y-m-d', $dias * 86400);
        $ano  = (int) substr($data, 0, 4);
        return ($ano >= 1900 && $ano <= (int) date('Y') + 1) ? $data : null;
    }

    if (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{2,4})$#', $valor, $m)) {
        $dia = (int) $m[1];
        $mes = (int) $m[2];
        $ano = (int) $m[3];
        if ($ano < 100) {
            $ano += $ano < 50 ? 2000 : 1900;
        }
    } elseif (preg_match('#^(\d{4})[/\-.](\d{1,2})[/\-.](\d{1,2})$#', $valor, $m)) {
        $ano = (int) $m[1];
        $mes = (int) $m[2];
        $dia = (int) $m[3];
    } else {
        return null;
    }

    return checkdate($mes, $dia, $ano) ? sprintf('%04d-%02d-%02d', $ano, $mes, $dia) : null;
}

// ---------------------------------------------------------------------
// Mapeamento das colunas e gravacao
// ---------------------------------------------------------------------

/**
 * Descobre as colunas MATRICULA, NOME e DATANASC a partir do cabecalho.
 *
 * @return array{matricula:int, nome:int, datanasc:?int, cabecalho:int}
 * @throws RuntimeException
 */
function matriculas_mapear_colunas(array $linhas): array
{
    $conhecidas = [
        'matricula' => ['matricula', 'matric', 'mat', 'matr', 'matricula-funcionario'],
        'nome'      => ['nome', 'funcionario', 'colaborador', 'nome-completo'],
        'datanasc'  => ['datanasc', 'data-nasc', 'dtnasc', 'nascimento', 'data-nascimento', 'data-de-nascimento'],
    ];

    foreach (array_slice($linhas, 0, 10, true) as $indice => $linha) {
        $mapa = ['matricula' => null, 'nome' => null, 'datanasc' => null];
        foreach ($linha as $coluna => $valor) {
            $chave = slugify((string) $valor);
            if ($chave === '') {
                continue;
            }
            foreach ($conhecidas as $campo => $apelidos) {
                if ($mapa[$campo] === null && in_array($chave, $apelidos, true)) {
                    $mapa[$campo] = (int) $coluna;
                    break;
                }
            }
        }
        if ($mapa['matricula'] !== null && $mapa['nome'] !== null) {
            return [
                'matricula' => $mapa['matricula'],
                'nome'      => $mapa['nome'],
                'datanasc'  => $mapa['datanasc'],
                'cabecalho' => (int) $indice,
            ];
        }
    }

    throw new RuntimeException('Cabeçalho não reconhecido. A planilha deve conter as colunas MATRICULA e NOME (e, opcionalmente, DATANASC).');
}

/**
 * Importa as linhas para a tabela de funcionarios.
 * Matriculas existentes sao atualizadas; novas sao inseridas.
 *
 * @return array{total:int, inseridos:int, atualizados:int, ignorados:int, detalhes:array<int, string>}
 */
function matriculas_importar(array $linhas, array $colunas, string $tabela): array
{
    $resumo = ['total' => 0, 'inseridos' => 0, 'atualizados' => 0, 'ignorados' => 0, 'detalhes' => []];
    $pdo = Database::pdo();

    $pdo->beginTransaction();
    try {
        foreach ($linhas as $indice => $linha) {
            if ($indice <= $colunas['cabecalho']) {
                continue;
            }

            $matricula = trim((string) ($linha[$colunas['matricula']] ?? ''));
            $matricula = preg_replace('/\.0+$/', '', $matricula) ?? $matricula;

            if ($matricula === '') {
                continue;
            }
            $resumo['total']++;

            if (mb_strlen($matricula) > 15) {
                $resumo['ignorados']++;
                matriculas_detalhe($resumo, 'Matrícula ' . $matricula . ' ignorada: excede 15 caracteres.');
                continue;
            }

            $nome = trim((string) ($linha[$colunas['nome']] ?? ''));
            $data = $colunas['datanasc'] !== null
                ? xlsx_para_data((string) ($linha[$colunas['datanasc']] ?? ''))
                : null;

            if ($nome === '') {
                matriculas_detalhe($resumo, 'Matrícula ' . $matricula . ': nome não informado na planilha.');
            }

            $existente = Database::one("SELECT id FROM `$tabela` WHERE matricula = ? LIMIT 1", [$matricula]);

            if ($existente) {
                Database::run(
                    "UPDATE `$tabela`
                        SET nome = COALESCE(NULLIF(?, ''), nome),
                            datanasc = COALESCE(?, datanasc)
                      WHERE id = ?",
                    [$nome, $data, (int) $existente['id']]
                );
                $resumo['atualizados']++;
            } else {
                Database::run(
                    "INSERT INTO `$tabela` (matricula, nome, datanasc) VALUES (?, ?, ?)",
                    [$matricula, $nome !== '' ? $nome : null, $data]
                );
                $resumo['inseridos']++;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $resumo;
}

/** Acrescenta uma observacao ao resumo (limitado a 30 itens). */
function matriculas_detalhe(array &$resumo, string $mensagem): void
{
    if (count($resumo['detalhes']) < 30) {
        $resumo['detalhes'][] = $mensagem;
    }
}
