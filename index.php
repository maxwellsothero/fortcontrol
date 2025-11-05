<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ForteGestão - Upload Retorno Pagamento</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- CSS Customizado -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <!-- Header -->
        <div class="row">
            <div class="col-12">
                <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
                    <div class="container">
                        <a class="navbar-brand" href="#">
                            <i class="fas fa-chart-line me-2"></i>
                            ForteGestão
                        </a>
                        <span class="navbar-text">
                            Sistema de Retorno de Pagamentos
                        </span>
                    </div>
                </nav>
            </div>
        </div>

        <!-- Main Content -->
        <div class="container mt-4">
            <!-- Alert Area -->
            <div id="alertArea"></div>

            <!-- Upload Section -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-upload me-2"></i>
                                Upload de Arquivo - Retorno de Pagamentos
                            </h5>
                        </div>
                        <div class="card-body">
                            <form id="uploadForm" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label for="arquivo" class="form-label">
                                                <i class="fas fa-file-excel me-1"></i>
                                                Selecione o arquivo Excel ou CSV (.xlsx, .xls, .csv)
                                            </label>
                                            <input type="file" 
                                                   class="form-control" 
                                                   id="arquivo" 
                                                   name="arquivo" 
                                                   accept=".xlsx,.xls,.csv"
                                                   required>
                                            <div class="form-text">
                                                <strong>Formatos aceitos:</strong> Excel (.xlsx, .xls) ou CSV (.csv)<br>
                                                <strong>Tamanho máximo:</strong> 10MB
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">&nbsp;</label>
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-success btn-lg">
                                                    <i class="fas fa-cloud-upload-alt me-2"></i>
                                                    Fazer Upload
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Progress Bar -->
                                <div class="progress d-none" id="progressContainer">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                         role="progressbar" 
                                         style="width: 0%">
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results Section -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header bg-info text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-table me-2"></i>
                                Dados Importados - Retorno de Pagamentos
                            </h5>
                        </div>
                        <div class="card-body">
                            <div id="loadingTable" class="text-center d-none">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Carregando...</span>
                                </div>
                                <p class="mt-2">Carregando dados...</p>
                            </div>
                            
                            <div class="table-responsive">
                                <table id="tabelaRetorno" class="table table-striped table-hover" style="width:100%">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Nosso Número</th>
                                            <th>Seu Número</th>
                                            <th>Nome Pagador</th>
                                            <th>CPF/CNPJ</th>
                                            <th>Data Vencimento</th>
                                            <th>Data Pagamento</th>
                                            <th>Valor Título</th>
                                            <th>Valor Pago</th>
                                            <th>Carteira</th>
                                            <th>Forma Liquidação</th>
                                            <th>Data Criação</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Dados serão carregados via AJAX -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Script Customizado -->
    <script src="assets/js/script.js"></script>
</body>
</html>