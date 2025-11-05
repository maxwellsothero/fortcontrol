<?php
// debug.php

require_once 'vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['arquivo'])) {
    $arquivo = $_FILES['arquivo'];
    $arquivoTemp = $arquivo['tmp_name'];
    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    
    echo "<h2>Análise do Arquivo: " . htmlspecialchars($arquivo['name']) . "</h2>";
    
    try {
        if ($extensao === 'xlsx' || $extensao === 'xls') {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($arquivoTemp);
            $worksheet = $spreadsheet->getActiveSheet();
            
            $highestRow = $worksheet->getHighestRow();
            $highestColumn = $worksheet->getHighestColumn();
            $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
            
            echo "<h3>Informações do Arquivo:</h3>";
            echo "<p><strong>Total de linhas:</strong> $highestRow</p>";
            echo "<p><strong>Total de colunas:</strong> $highestColumnIndex</p>";
            
            echo "<h3>Cabeçalho (Primeira Linha):</h3>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr>";
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $valor = $worksheet->getCellByColumnAndRow($col, 1)->getCalculatedValue();
                echo "<th style='padding: 5px; background: #f0f0f0;'>" . htmlspecialchars($valor) . "</th>";
            }
            echo "</tr>";
            
            echo "<tr>";
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                echo "<td style='padding: 5px; text-align: center; font-size: 12px;'>Coluna " . $col . "</td>";
            }
            echo "</tr>";
            echo "</table>";
            
            echo "<h3>Primeiros 3 Registros:</h3>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            
            for ($row = 2; $row <= min(4, $highestRow); $row++) {
                echo "<tr>";
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $cell = $worksheet->getCellByColumnAndRow($col, $row);
                    
                    if (\PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
                        $valor = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($cell->getValue());
                        $valor = $valor->format('d/m/Y');
                    } else {
                        $valor = $cell->getCalculatedValue();
                    }
                    
                    echo "<td style='padding: 5px;'>" . htmlspecialchars($valor) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Erro: " . $e->getMessage() . "</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug - Análise de Arquivo</title>
    <meta charset="UTF-8">
</head>
<body>
    <h1>Analisador de Estrutura de Arquivo</h1>
    
    <form method="POST" enctype="multipart/form-data">
        <p>
            <label>Selecione o arquivo Excel:</label><br>
            <input type="file" name="arquivo" accept=".xlsx,.xls" required>
        </p>
        <p>
            <button type="submit">Analisar Estrutura</button>
        </p>
    </form>
</body>
</html>