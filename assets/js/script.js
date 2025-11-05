// assets/js/script.js

$(document).ready(function() {
    // Inicializar DataTable
    let tabela = $('#tabelaRetorno').DataTable({
        "processing": true,
        "serverSide": false,
        "ajax": {
            "url": "upload.php",
            "type": "GET",
            "dataSrc": "data",
            "error": function(xhr, error, code) {
                console.log('Erro AJAX:', xhr.responseText);
                mostrarAlerta('danger', 'Erro ao carregar dados: ' + error);
            }
        },
        "columns": [
            { 
                "data": "id", 
                "title": "ID",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "seu_numero", 
                "title": "Nº Documento",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "nosso_numero", 
                "title": "Nosso Número",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "nome_pagador", 
                "title": "Nome Pagador",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "cpf_cnpj_formatado", 
                "title": "CPF/CNPJ",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "data_vencimento_formatada", 
                "title": "Vencimento",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "data_pagamento_formatada", 
                "title": "Dt. Pagamento",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "valor_titulo_formatado", 
                "title": "Valor Doc.",
                "defaultContent": "R$ 0,00",
                "render": function(data, type, row) {
                    return data || 'R$ 0,00';
                }
            },
            { 
                "data": "valor_pago_formatado", 
                "title": "Valor Pago",
                "defaultContent": "R$ 0,00",
                "render": function(data, type, row) {
                    return data || 'R$ 0,00';
                }
            },
            { 
                "data": "juros_multa_formatado", 
                "title": "Juros/Multa",
                "defaultContent": "R$ 0,00",
                "render": function(data, type, row) {
                    return data || 'R$ 0,00';
                }
            },
            { 
                "data": "forma_liquidacao", 
                "title": "Canal Pagamento",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "data_credito_formatada", 
                "title": "Dt. Crédito",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "origem_retorno", 
                "title": "Bco./Ag.",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "motivo_ocorrencia", 
                "title": "Motivos",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            },
            { 
                "data": "data_criacao_formatada", 
                "title": "Data Criação",
                "defaultContent": "",
                "render": function(data, type, row) {
                    return data || '';
                }
            }
        ],
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json"
        },
        "responsive": true,
        "pageLength": 25,
        "order": [[0, "desc"]],
        "columnDefs": [
            {
                "targets": [7, 8, 9], // Colunas de valores
                "className": "text-end"
            },
            {
                "targets": [0], // ID
                "width": "60px"
            },
            {
                "targets": [3], // Nome Pagador
                "width": "200px"
            },
            {
                "targets": [4], // CPF/CNPJ
                "width": "150px",
                "className": "text-center"
            }
        ],
        "initComplete": function() {
            console.log('DataTable inicializada com sucesso');
        },
        "drawCallback": function(settings) {
            console.log('DataTable redesenhada');
        }
    });

    // Handle do formulário de upload
    $('#uploadForm').on('submit', function(e) {
        e.preventDefault();
        
        let formData = new FormData(this);
        let arquivo = $('#arquivo')[0].files[0];
        
        if (!arquivo) {
            mostrarAlerta('warning', 'Por favor, selecione um arquivo.');
            return;
        }

        // Mostrar progress bar
        $('#progressContainer').removeClass('d-none');
        $('.progress-bar').css('width', '0%');
        
        // Desabilitar botão
        $('button[type="submit"]').prop('disabled', true).html(
            '<i class="fas fa-spinner fa-spin me-2"></i>Processando...'
        );

        $.ajax({
            url: 'upload.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            xhr: function() {
                let xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        let percentComplete = (evt.loaded / evt.total) * 100;
                        $('.progress-bar').css('width', percentComplete + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                console.log('Resposta do upload:', response);
                
                if (response.sucesso) {
                    mostrarAlerta('success', response.mensagem);
                    $('#uploadForm')[0].reset();
                    
                    // Log do debug se disponível
                    if (response.dados && response.dados.debug) {
                        console.log('Debug info:', response.dados.debug);
                    }
                    
                    // Recarregar tabela
                    tabela.ajax.reload(null, false);
                } else {
                    mostrarAlerta('danger', response.mensagem);
                }
            },
            error: function(xhr, status, error) {
                console.log('Erro no upload:', xhr.responseText);
                let mensagem = 'Erro na comunicação com o servidor';
                
                try {
                    let response = JSON.parse(xhr.responseText);
                    if (response.mensagem) {
                        mensagem = response.mensagem;
                    }
                } catch (e) {
                    mensagem += ': ' + error;
                }
                
                mostrarAlerta('danger', mensagem);
            },
            complete: function() {
                // Esconder progress bar
                setTimeout(function() {
                    $('#progressContainer').addClass('d-none');
                    $('.progress-bar').css('width', '0%');
                }, 1000);
                
                // Reabilitar botão
                $('button[type="submit"]').prop('disabled', false).html(
                    '<i class="fas fa-cloud-upload-alt me-2"></i>Fazer Upload'
                );
            }
        });
    });

    function mostrarAlerta(tipo, mensagem) {
        let icone = '';
        switch(tipo) {
            case 'success':
                icone = '<i class="fas fa-check-circle me-2"></i>';
                break;
            case 'danger':
                icone = '<i class="fas fa-exclamation-triangle me-2"></i>';
                break;
            case 'warning':
                icone = '<i class="fas fa-exclamation-circle me-2"></i>';
                break;
            case 'info':
                icone = '<i class="fas fa-info-circle me-2"></i>';
                break;
        }

        let alerta = `
            <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
                ${icone}${mensagem}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        $('#alertArea').html(alerta);
        
        // Auto-remover após 5 segundos
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }

    // Validação de arquivo
    $('#arquivo').on('change', function() {
        let arquivo = this.files[0];
        if (arquivo) {
            let extensao = arquivo.name.split('.').pop().toLowerCase();
            let extensoesPermitidas = ['csv', 'xlsx', 'xls'];
            
            if (!extensoesPermitidas.includes(extensao)) {
                mostrarAlerta('warning', 'Formato de arquivo não suportado. Use CSV, XLSX ou XLS.');
                $(this).val('');
                return;
            }
            
            // Verificar tamanho (máximo 10MB)
            if (arquivo.size > 10 * 1024 * 1024) {
                mostrarAlerta('warning', 'Arquivo muito grande. Tamanho máximo: 10MB.');
                $(this).val('');
                return;
            }
            
            // Mostrar informações do arquivo
            let tamanho = (arquivo.size / 1024 / 1024).toFixed(2);
            mostrarAlerta('info', `Arquivo selecionado: ${arquivo.name} (${tamanho} MB)`);
        }
    });

    // Botão para recarregar dados
    $('<button class="btn btn-outline-primary btn-sm ms-2" id="reloadData">' +
      '<i class="fas fa-sync-alt"></i> Atualizar</button>')
      .appendTo('.dataTables_filter')
      .on('click', function() {
          tabela.ajax.reload();
          mostrarAlerta('info', 'Dados atualizados!');
      });
});
// Adicionar após $(document).ready(function() {

// Debug: testar endpoint diretamente
$.get('upload.php')
    .done(function(data) {
        console.log('Teste direto do endpoint:', data);
    })
    .fail(function(xhr, status, error) {
        console.log('Erro no teste direto:', xhr.responseText);
    });