<?php
// upload.php

// Configurar headers e tratamento de erros
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

require_once 'config/database.php';

// Verificar se o PhpSpreadsheet está instalado
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
}

function enviarResposta($sucesso, $mensagem, $dados = null) {
    // Limpar qualquer output anterior
    if (ob_get_level()) {
        ob_clean();
    }
    
    $response = [
        'sucesso' => $sucesso,
        'mensagem' => $mensagem,
        'dados' => $dados
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

function detectarSeparadorCSV($arquivo) {
    $handle = fopen($arquivo, 'r');
    $primeiraLinha = fgets($handle);
    fclose($handle);
    
    $separadores = ["\t", ';', ',', '|'];
    $contadores = [];
    
    foreach ($separadores as $sep) {
        $contadores[$sep] = substr_count($primeiraLinha, $sep);
    }
    
    return array_search(max($contadores), $contadores);
}

function lerArquivoCSV($arquivo) {
    $dados = [];
    
    // Detectar separador
    $separador = detectarSeparadorCSV($arquivo);
    
    if (($handle = fopen($arquivo, "r")) !== FALSE) {
        // Detectar encoding
        $content = file_get_contents($arquivo);
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'ISO-8859-1');
            file_put_contents($arquivo, $content);
        }
        
        $handle = fopen($arquivo, "r");
        $cabecalho = fgetcsv($handle, 2000, $separador);
        
        if ($cabecalho) {
            // Limpar cabeçalho
            $cabecalho = array_map('trim', $cabecalho);
            
            while (($linha = fgetcsv($handle, 2000, $separador)) !== FALSE) {
                if (count($linha) >= count($cabecalho)) {
                    $registro = array_combine($cabecalho, $linha);
                    $dados[] = $registro;
                }
            }
        }
        fclose($handle);
    }
    return $dados;
}

function lerArquivoExcel($arquivo) {
    if (!class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
        throw new Exception('PhpSpreadsheet não está instalado. Execute: composer install');
    }
    
    try {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($arquivo);
        $worksheet = $spreadsheet->getActiveSheet();
        $dados = [];
        
        $highestRow = $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        
        // Ler cabeçalho (primeira linha)
        $cabecalho = [];
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $valor = $worksheet->getCellByColumnAndRow($col, 1)->getCalculatedValue();
            $cabecalho[] = trim($valor);
        }
        
        // Ler dados (a partir da linha 3, pulando a linha 2 que tem "Coluna X")
        for ($row = 3; $row <= $highestRow; $row++) {
            $linha = [];
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $cell = $worksheet->getCellByColumnAndRow($col, $row);
                
                // Verificar se é uma data
                if (\PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
                    $valor = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($cell->getValue());
                    $valor = $valor->format('d/m/Y');
                } else {
                    $valor = $cell->getCalculatedValue();
                }
                
                $linha[] = $valor;
            }
            
            if (count($linha) >= count($cabecalho)) {
                $registro = array_combine($cabecalho, $linha);
                $dados[] = $registro;
            }
        }
        
        return $dados;
        
    } catch (Exception $e) {
        throw new Exception('Erro ao ler arquivo Excel: ' . $e->getMessage());
    }
}

function mapearColunas($cabecalho) {
    // Mapeamento específico para o relatório fornecido
    $mapeamento = [
        'nosso_numero' => ['Nosso Número', 'Nosso Numero'],
        'seu_numero' => ['Nº Documento', 'No Documento', 'Numero Documento'],
        'data_vencimento' => ['Vencimento'],
        'data_pagamento' => ['Dt. Pagamento', 'Data Pagamento'],
        'valor_titulo' => ['Valor Doc.', 'Valor Documento'],
        'valor_pago' => ['Valor Pago'],
        'juros_multa' => ['Juros', 'Multa'],
        'valor_liquido' => ['Valor Pago'], // Usar o mesmo que valor pago
        'forma_liquidacao' => ['Canal de Pagamento'],
        'motivo_ocorrencia' => ['Motivos', 'Situação'],
        'data_credito' => ['Dt. Crédito', 'Data Credito'],
        'origem_retorno' => ['Bco./Ag. Recebedora', 'Banco Recebedor'],
        'cnpj_cpf_pagador' => ['Inscrição Pagador', 'CPF/CNPJ Pagador'],
        'nome_pagador' => ['Nome Pagador'],
        'carteira' => ['Carteira'], // Pode não existir no relatório
        'variacao_carteira' => ['Variação Carteira'],
        'conta_corrente' => ['Conta Corrente'],
        'dv_conta' => ['DV Conta'],
        'nosso_numero_correspondente' => ['Nosso Número Correspondente'],
        'valor_desconto' => ['Valor Desconto'],
        'abatimento' => ['Abatimento'],
        'protocolo' => ['Protocolo'],
        'situacao' => ['Situação'],
        'ocorrencia_retorno' => ['Oc. Retorno'],
        'data_registro' => ['Dt. Registro'],
        'emissao' => ['Emissão']
    ];
    
    $colunasMapeadas = [];
    
    foreach ($mapeamento as $campo => $variacoes) {
        foreach ($variacoes as $variacao) {
            foreach ($cabecalho as $index => $coluna) {
                if (strcasecmp(trim($coluna), trim($variacao)) === 0) {
                    $colunasMapeadas[$campo] = $coluna;
                    break 2;
                }
            }
        }
    }
    
    return $colunasMapeadas;
}

function formatarData($data) {
    if (empty($data) || $data === '' || $data === null) {
        return null;
    }
    
    // Limpar a data
    $data = trim($data);
    
    // Se for número (Excel date serial)
    if (is_numeric($data) && $data > 25569) {
        try {
            $timestamp = ($data - 25569) * 86400;
            return date('Y-m-d', $timestamp);
        } catch (Exception $e) {
            return null;
        }
    }
    
    // Tentar diferentes formatos de data
    $formatos = ['d/m/Y', 'Y-m-d', 'd-m-Y', 'm/d/Y', 'Y/m/d', 'd/m/y'];
    
    foreach ($formatos as $formato) {
        $dateTime = DateTime::createFromFormat($formato, $data);
        if ($dateTime !== false) {
            return $dateTime->format('Y-m-d');
        }
    }
    
    return null;
}

function formatarValor($valor) {
    if (empty($valor) || $valor === '' || $valor === null) {
        return 0.00;
    }
    
    // Converter para string se necessário
    $valor = strval($valor);
    
    // Remove espaços
    $valor = trim($valor);
    
    // Remove caracteres não numéricos exceto vírgula, ponto e sinal de menos
    $valor = preg_replace('/[^\d,.-]/', '', $valor);
    
    // Se tem vírgula e ponto, assumir que vírgula é separador de milhares
    if (strpos($valor, ',') !== false && strpos($valor, '.') !== false) {
        $valor = str_replace(',', '', $valor);
    } else {
        // Substitui vírgula por ponto
        $valor = str_replace(',', '.', $valor);
    }
    
    return floatval($valor);
}

function calcularJurosMulta($juros, $multa) {
    $valorJuros = formatarValor($juros);
    $valorMulta = formatarValor($multa);
    return $valorJuros + $valorMulta;
}

function formatarCPFCNPJ($documento) {
    if (empty($documento)) return '';
    
    // Remove caracteres não numéricos
    $documento = preg_replace('/[^0-9]/', '', $documento);
    
    if (strlen($documento) == 11) {
        // CPF: 000.000.000-00
        return substr($documento, 0, 3) . '.' . 
               substr($documento, 3, 3) . '.' . 
               substr($documento, 6, 3) . '-' . 
               substr($documento, 9, 2);
    } elseif (strlen($documento) == 14) {
        // CNPJ: 00.000.000/0000-00
        return substr($documento, 0, 2) . '.' . 
               substr($documento, 2, 3) . '.' . 
               substr($documento, 5, 3) . '/' . 
               substr($documento, 8, 4) . '-' . 
               substr($documento, 12, 2);
    }
    
    return $documento;
}

// Verificar método da requisição
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    try {
        // Verificar se arquivo foi enviado
        if (!isset($_FILES['arquivo']) || $_FILES['arquivo']['error'] !== UPLOAD_ERR_OK) {
            enviarResposta(false, 'Erro no upload do arquivo.');
        }

        $arquivo = $_FILES['arquivo'];
        $nomeArquivo = $arquivo['name'];
        $arquivoTemp = $arquivo['tmp_name'];
        $extensao = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));

        // Validar extensão
        $extensoesPermitidas = ['csv', 'xlsx', 'xls'];
        if (!in_array($extensao, $extensoesPermitidas)) {
            enviarResposta(false, 'Formato de arquivo não suportado. Use CSV, XLSX ou XLS.');
        }

        // Ler dados do arquivo
        $dados = [];
        if ($extensao === 'csv') {
            $dados = lerArquivoCSV($arquivoTemp);
        } else {
            $dados = lerArquivoExcel($arquivoTemp);
        }

        if (empty($dados)) {
            enviarResposta(false, 'Não foi possível ler os dados do arquivo ou o arquivo está vazio.');
        }

        // Mapear colunas automaticamente
        $primeiroRegistro = $dados[0];
        $cabecalho = array_keys($primeiroRegistro);
        $colunasMapeadas = mapearColunas($cabecalho);

        // Debug: mostrar mapeamento
        $debugInfo = [
            'cabecalho_original' => $cabecalho,
            'colunas_mapeadas' => $colunasMapeadas,
            'total_registros' => count($dados),
            'primeiro_registro' => $dados[0] ?? null
        ];

        // Preparar SQL de inserção
        $sql = "INSERT INTO retornopag (
            `Nosso Número`, `Seu Número`, `Data Vencimento`, `Data Pagamento`,
            `Valor Título`, `Valor Pago`, `Juros/Multa/Encargos`, `Valor Líquido`,
            `Forma Liquidação`, `Motivo Ocorrência`, `Data Crédito`, `Origem Retorno`,
            `CNPJ/CPF Pagador`, `Nome Pagador`, `Carteira`, `Variação Carteira`,
            `Conta Corrente`, `DV Conta`, `Nosso Número Correspondente`
        ) VALUES (
            :nosso_numero, :seu_numero, :data_vencimento, :data_pagamento,
            :valor_titulo, :valor_pago, :juros_multa, :valor_liquido,
            :forma_liquidacao, :motivo_ocorrencia, :data_credito, :origem_retorno,
            :cnpf_cpf_pagador, :nome_pagador, :carteira, :variacao_carteira,
            :conta_corrente, :dv_conta, :nosso_numero_correspondente
        )";

        $stmt = $pdo->prepare($sql);

        $registrosInseridos = 0;
        $erros = [];

        foreach ($dados as $index => $registro) {
            try {
                // Calcular juros + multa
                $juros = isset($colunasMapeadas['juros_multa']) ? 
                    formatarValor($registro[$colunasMapeadas['juros_multa']] ?? '') : 0.00;
                $multa = isset($registro['Multa']) ? formatarValor($registro['Multa']) : 0.00;
                $jurosMultaTotal = $juros + $multa;

                // Usar mapeamento para extrair valores
                $parametros = [
                    ':nosso_numero' => isset($colunasMapeadas['nosso_numero']) ? 
                        trim($registro[$colunasMapeadas['nosso_numero']] ?? '') : '',
                    ':seu_numero' => isset($colunasMapeadas['seu_numero']) ? 
                        trim($registro[$colunasMapeadas['seu_numero']] ?? '') : '',
                    ':data_vencimento' => isset($colunasMapeadas['data_vencimento']) ? 
                        formatarData($registro[$colunasMapeadas['data_vencimento']] ?? '') : null,
                    ':data_pagamento' => isset($colunasMapeadas['data_pagamento']) ? 
                        formatarData($registro[$colunasMapeadas['data_pagamento']] ?? '') : null,
                    ':valor_titulo' => isset($colunasMapeadas['valor_titulo']) ? 
                        formatarValor($registro[$colunasMapeadas['valor_titulo']] ?? '') : 0.00,
                    ':valor_pago' => isset($colunasMapeadas['valor_pago']) ? 
                        formatarValor($registro[$colunasMapeadas['valor_pago']] ?? '') : 0.00,
                    ':juros_multa' => $jurosMultaTotal,
                    ':valor_liquido' => isset($colunasMapeadas['valor_pago']) ? 
                        formatarValor($registro[$colunasMapeadas['valor_pago']] ?? '') : 0.00,
                    ':forma_liquidacao' => isset($colunasMapeadas['forma_liquidacao']) ? 
                        trim($registro[$colunasMapeadas['forma_liquidacao']] ?? '') : '',
                    ':motivo_ocorrencia' => isset($colunasMapeadas['motivo_ocorrencia']) ? 
                        trim($registro[$colunasMapeadas['motivo_ocorrencia']] ?? '') : '',
                    ':data_credito' => isset($colunasMapeadas['data_credito']) ? 
                        formatarData($registro[$colunasMapeadas['data_credito']] ?? '') : null,
                    ':origem_retorno' => isset($colunasMapeadas['origem_retorno']) ? 
                        trim($registro[$colunasMapeadas['origem_retorno']] ?? '') : '',
                    ':cnpf_cpf_pagador' => isset($colunasMapeadas['cnpj_cpf_pagador']) ? 
                        trim($registro[$colunasMapeadas['cnpj_cpf_pagador']] ?? '') : '',
                    ':nome_pagador' => isset($colunasMapeadas['nome_pagador']) ? 
                        trim($registro[$colunasMapeadas['nome_pagador']] ?? '') : '',
                    ':carteira' => isset($colunasMapeadas['carteira']) ? 
                        trim($registro[$colunasMapeadas['carteira']] ?? '') : '',
                    ':variacao_carteira' => isset($colunasMapeadas['variacao_carteira']) ? 
                        trim($registro[$colunasMapeadas['variacao_carteira']] ?? '') : '',
                    ':conta_corrente' => isset($colunasMapeadas['conta_corrente']) ? 
                        trim($registro[$colunasMapeadas['conta_corrente']] ?? '') : '',
                    ':dv_conta' => isset($colunasMapeadas['dv_conta']) ? 
                        trim($registro[$colunasMapeadas['dv_conta']] ?? '') : '',
                    ':nosso_numero_correspondente' => isset($colunasMapeadas['nosso_numero_correspondente']) ? 
                        trim($registro[$colunasMapeadas['nosso_numero_correspondente']] ?? '') : ''
                ];
                
                $stmt->execute($parametros);
                $registrosInseridos++;
                
            } catch (PDOException $e) {
                $erros[] = "Linha " . ($index + 3) . ": " . $e->getMessage(); // +3 porque pulamos 2 linhas
            }
        }

        $mensagem = "Upload concluído! $registrosInseridos registros inseridos.";
        if (!empty($erros)) {
            $mensagem .= " Erros encontrados: " . implode(", ", array_slice($erros, 0, 3));
        }

        enviarResposta(true, $mensagem, [
            'registros_inseridos' => $registrosInseridos,
            'debug' => $debugInfo
        ]);

    } catch (Exception $e) {
        enviarResposta(false, 'Erro interno: ' . $e->getMessage());
    }
}

// Se for GET, retornar dados da tabela para DataTables
// Substituir a parte do GET no upload.php

if ($method === 'GET') {
    try {
        // Verificar se a tabela existe e tem dados
        $checkSql = "SELECT COUNT(*) as total FROM retornopag";
        $checkStmt = $pdo->query($checkSql);
        $total = $checkStmt->fetch()['total'];

        if ($total == 0) {
            // Retornar estrutura vazia para DataTables
            echo json_encode([
                'data' => [],
                'recordsTotal' => 0,
                'recordsFiltered' => 0
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $sql = "SELECT 
            COALESCE(id, 0) as id,
            COALESCE(`Nosso Número`, '') as nosso_numero,
            COALESCE(`Seu Número`, '') as seu_numero,
            CASE 
                WHEN `Data Vencimento` IS NOT NULL 
                THEN DATE_FORMAT(`Data Vencimento`, '%d/%m/%Y') 
                ELSE '' 
            END as data_vencimento_formatada,
            CASE 
                WHEN `Data Pagamento` IS NOT NULL 
                THEN DATE_FORMAT(`Data Pagamento`, '%d/%m/%Y') 
                ELSE '' 
            END as data_pagamento_formatada,
            CASE 
                WHEN `Valor Título` IS NOT NULL 
                THEN CONCAT('R\$ ', FORMAT(`Valor Título`, 2, 'pt_BR'))
                ELSE 'R\$ 0,00'
            END as valor_titulo_formatado,
            CASE 
                WHEN `Valor Pago` IS NOT NULL 
                THEN CONCAT('R\$ ', FORMAT(`Valor Pago`, 2, 'pt_BR'))
                ELSE 'R\$ 0,00'
            END as valor_pago_formatado,
            CASE 
                WHEN `Juros/Multa/Encargos` IS NOT NULL 
                THEN CONCAT('R\$ ', FORMAT(`Juros/Multa/Encargos`, 2, 'pt_BR'))
                ELSE 'R\$ 0,00'
            END as juros_multa_formatado,
            CASE 
                WHEN `Valor Líquido` IS NOT NULL 
                THEN CONCAT('R\$ ', FORMAT(`Valor Líquido`, 2, 'pt_BR'))
                ELSE 'R\$ 0,00'
            END as valor_liquido_formatado,
            COALESCE(`Nome Pagador`, '') as nome_pagador,
            COALESCE(`CNPJ/CPF Pagador`, '') as cpf_cnpj_pagador,
            COALESCE(`Carteira`, '') as carteira,
            COALESCE(`Forma Liquidação`, '') as forma_liquidacao,
            CASE 
                WHEN `Data Crédito` IS NOT NULL 
                THEN DATE_FORMAT(`Data Crédito`, '%d/%m/%Y') 
                ELSE '' 
            END as data_credito_formatada,
            COALESCE(`Origem Retorno`, '') as origem_retorno,
            COALESCE(`Motivo Ocorrência`, '') as motivo_ocorrencia,
            CASE 
                WHEN created_at IS NOT NULL 
                THEN DATE_FORMAT(created_at, '%d/%m/%Y %H:%i:%s')
                ELSE ''
            END as data_criacao_formatada
        FROM retornopag 
        ORDER BY created_at DESC 
        LIMIT 1000";

        $stmt = $pdo->query($sql);
        $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Garantir que todos os campos existam
        $dadosLimpos = [];
        foreach ($dados as $linha) {
            $dadosLimpos[] = [
                'id' => strval($linha['id'] ?? '0'),
                'nosso_numero' => strval($linha['nosso_numero'] ?? ''),
                'seu_numero' => strval($linha['seu_numero'] ?? ''),
                'data_vencimento_formatada' => strval($linha['data_vencimento_formatada'] ?? ''),
                'data_pagamento_formatada' => strval($linha['data_pagamento_formatada'] ?? ''),
                'valor_titulo_formatado' => strval($linha['valor_titulo_formatado'] ?? 'R\$ 0,00'),
                'valor_pago_formatado' => strval($linha['valor_pago_formatado'] ?? 'R\$ 0,00'),
                'juros_multa_formatado' => strval($linha['juros_multa_formatado'] ?? 'R\$ 0,00'),
                'valor_liquido_formatado' => strval($linha['valor_liquido_formatado'] ?? 'R\$ 0,00'),
                'nome_pagador' => strval($linha['nome_pagador'] ?? ''),
                'cpf_cnpj_formatado' => formatarCPFCNPJ($linha['cpf_cnpj_pagador'] ?? ''),
                'carteira' => strval($linha['carteira'] ?? ''),
                'forma_liquidacao' => strval($linha['forma_liquidacao'] ?? ''),
                'data_credito_formatada' => strval($linha['data_credito_formatada'] ?? ''),
                'origem_retorno' => strval($linha['origem_retorno'] ?? ''),
                'motivo_ocorrencia' => strval($linha['motivo_ocorrencia'] ?? ''),
                'data_criacao_formatada' => strval($linha['data_criacao_formatada'] ?? '')
            ];
        }

        echo json_encode([
            'data' => $dadosLimpos,
            'recordsTotal' => count($dadosLimpos),
            'recordsFiltered' => count($dadosLimpos)
        ], JSON_UNESCAPED_UNICODE);

    } catch (PDOException $e) {
        echo json_encode([
            'error' => 'Erro ao buscar dados: ' . $e->getMessage(),
            'data' => []
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// Método não suportado
http_response_code(405);
echo json_encode(['error' => 'Método não permitido'], JSON_UNESCAPED_UNICODE);
?>