<?php
/**
 * Plugin Name: Custom Integration RD Station
 * Plugin URI: https://devtr.com.br/
 * Description: Recebe dados de formulários (Forminator) via Webhook e envia como conversão para o RD Station Marketing.
 * Version: 1.0.0
 * Author: Jessé Tavares
 * Author URI: https://devtr.com.br/
 * Text Domain: custom-integration-rd
 * License: GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CIRD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CIRD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CIRD_VERSION', '1.0.2' );

$upload_dir = wp_upload_dir();
define( 'CIRD_LOG_DIR', CIRD_PLUGIN_DIR );
if ( ! file_exists( CIRD_LOG_DIR ) ) {
    wp_mkdir_p( CIRD_LOG_DIR );
}

add_action( 'admin_menu', 'cird_add_admin_menu' );
add_action( 'admin_init', 'cird_register_settings' );

function cird_add_admin_menu() {
    add_options_page(
        'Custom RD Integration',
        'Custom RD',
        'manage_options',
        'cird-settings',
        'cird_settings_page'
    );
}

function cird_register_settings() {
    register_setting( 'cird_settings_group', 'cird_rd_api_key', array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
    ));

    register_setting( 'cird_settings_group', 'cird_conversion_identifier', array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'formulario-qisolution',
    ) );
}

function cird_settings_page() {
    ?>
    <div class="wrap">
        <h1>🔗 Integração RD Station</h1>
        <p>Configure sua API Key do RD Station Marketing para enviar conversões automaticamente.</p>
        <form method="post" action="options.php">
            <?php settings_fields( 'cird_settings_group' ); ?>
            <?php do_settings_sections( 'cird_settings_group' ); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="cird_rd_api_key">API Key do RD Station</label>
                    </th>
                    <td>
                        <input type="text" id="cird_rd_api_key" name="cird_rd_api_key"
                               value="<?php echo esc_attr( get_option( 'cird_rd_api_key' ) ); ?>"
                               class="regular-text" placeholder="Cole sua API Key aqui" />
                        <p class="description">
                            Gere sua API Key em: RD Station → App Store → Chaves de API.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cird_conversion_identifier">Identificador da Conversão</label>
                    </th>
                    <td>
                        <input type="text" id="cird_conversion_identifier" name="cird_conversion_identifier"
                               value="<?php echo esc_attr( get_option( 'cird_conversion_identifier', 'formulario-qisolution' ) ); ?>"
                               class="regular-text" placeholder="formulario-qisolution" />
                        <p class="description">
                            Nome que identifica o formulário no RD Station (ex: formulario-contato, landing-page-ebook).
                        </p>
                    </td>
                </tr>
            </table>
            <?php submit_button( 'Salvar Configurações' ); ?>
        </form>

        <script>
        document.getElementById('cird-test-btn').addEventListener('click', function() {
            var resultDiv = document.getElementById('cird-test-result');
            resultDiv.innerHTML = '<em>Enviando...</em>';

            fetch('<?php echo esc_url( rest_url( 'cird/v1/send' ) ); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': '<?php echo wp_create_nonce( 'wp_rest' ); ?>'
                },
                body: JSON.stringify({
                    nome: 'Lead de Teste',
                    telefone: '11999999999',
                    email: 'teste@exemplo.com',
                    instituicao: 'Instituição Teste',
                    nome_instituicao: 'Nome da Instituição',
                    cargo: 'Coordenador',
                    qtd_alunos: '500',
                    mensagem: 'Mensagem de teste enviada via botão de teste na configuração.',
                    aceite: true
                })
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (data.success) {
                    resultDiv.innerHTML = '<span style="color:green;">✅ ' + data.message + '</span>';
                } else {
                    resultDiv.innerHTML = '<span style="color:red;">❌ ' + (data.message || JSON.stringify(data)) + '</span>';
                }
            })
            .catch(function(err) {
                resultDiv.innerHTML = '<span style="color:red;">❌ Erro: ' + err.message + '</span>';
            });
        });
        </script>

        <hr />
        <h2>📄 Log de Envios</h2>
        <p>Últimas entradas do log de integração com o RD Station.</p>

        <?php
        // Limpar log se solicitado
        if ( isset( $_POST['cird_clear_log'] ) && check_admin_referer( 'cird_clear_log_action' ) ) {
            $log_file = CIRD_LOG_DIR . 'cird-debug.log';
            if ( file_exists( $log_file ) ) {
                file_put_contents( $log_file, '' );
                echo '<div class="notice notice-success"><p>Log limpo com sucesso!</p></div>';
            }
        }

        $log_file = CIRD_LOG_DIR . 'cird-debug.log';
        if ( file_exists( $log_file ) && filesize( $log_file ) > 0 ) {
            $log_content = file_get_contents( $log_file );
            $lines = explode( "\n", trim( $log_content ) );
            $lines = array_slice( $lines, -50 ); // Últimas 50 linhas
            ?>
            <textarea readonly rows="15" style="width:100%; font-family:monospace; font-size:12px; background:#1e1e1e; color:#d4d4d4; padding:10px; border-radius:4px;"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
            <form method="post" style="margin-top: 10px;">
                <?php wp_nonce_field( 'cird_clear_log_action' ); ?>
                <button type="submit" name="cird_clear_log" value="1" class="button button-secondary" onclick="return confirm('Tem certeza que deseja limpar o log?');">🗑️ Limpar Log</button>
            </form>
        <?php } else { ?>
            <p style="color: #999;"><em>Nenhum log registrado ainda.</em></p>
        <?php } ?>
    </div>
    <?php
}


function cird_log( $message ) {
    $log_file = CIRD_LOG_DIR . 'cird-debug.log';
    $timestamp = current_time( 'Y-m-d H:i:s' );
    error_log( "[{$timestamp}] {$message}\n", 3, $log_file );
}


add_shortcode( 'form_rd_integration', 'cird_shortcode_handler' );

function cird_shortcode_handler( $atts ) {

    $atts = shortcode_atts( array(
        'form_id' => '',
    ), $atts, 'form_rd_integration' );

    $form_id = absint( $atts['form_id'] );

    if ( ! $form_id ) {
        if ( current_user_can( 'manage_options' ) ) {
            return '<p style="color:red;"><strong>[CIRD]</strong> Shortcode sem form_id. Use: <code>[form_rd_integration form_id="1"]</code></p>';
        }
        return '';
    }

    // Enqueue do script apenas nesta página
    wp_enqueue_script(
        'cird-frontend',
        CIRD_PLUGIN_URL . 'assets/js/cird-frontend.js',
        array(),
        CIRD_VERSION,
        true
    );

    wp_localize_script( 'cird-frontend', 'cirdConfig', array(
        'apiUrl' => rest_url( 'cird/v1/send' ),
        'nonce'  => wp_create_nonce( 'wp_rest' ),
        'formId' => $form_id,
    ) );

    // O shortcode não renderiza nada visível (apenas carrega o JS)
    return '<!-- CIRD: Integração RD Station ativa para Forminator #' . $form_id . ' -->';
}

add_action('forminator_form_after_save_entry', 'my_form_submit', 10, 2);

function my_form_submit($form_id, $response) {
    $log_file = CIRD_LOG_DIR . 'cird-debug.log';

    if ( $response && is_array( $response ) ) {
        if ( $response['success'] ) { 
            if ( $form_id == 8885 || $form_id == 8886 ) { // Substitua pelos IDs reais dos seus formulários
                $entry = Forminator_Form_Entry_Model::get_latest_entry_by_form_id( $form_id ); 
            } else {
                error_log('Form ID não corresponde: esperado 8885, recebido ' . $form_id . PHP_EOL, 3, $log_file);
                return;
            }
            
        } else {
            error_log('Erro na resposta: ' . print_r($response, true), 3, $log_file);
            return;
        }
    }

    $fields = $entry->meta_data;

    $data = [];

    // Mapeamento dos campos do Forminator para os nomes esperados
    $data['nome'] = $fields['name-1']['value'] ?? '';
    $data['telefone'] = $fields['phone-1']['value'] ?? '';
    $data['email'] = $fields['email-1']['value'] ?? '';
    
    $data['instituicao'] = $fields['select-2']['value'] ?? '';
    $data['nome_instituicao'] = $fields['text-7']['value'] ?? '';
    $data['cargo'] = $fields['select-1']['value'] ?? '';
    $data['qtd_alunos'] = $fields['select-3']['value'] ?? '';
    $data['message'] = $fields['textarea-1']['value'] ?? '';

    $data['traffic_source'] = $fields['text-1']['value'] ?? '';
    $data['traffic_medium'] = $fields['text-2']['value'] ?? '';
    $data['traffic_campaign'] = $fields['text-3']['value'] ?? '';
    $data['cf_utm_term'] = $fields['text-4']['value'] ?? '';
    $data['cf_utm_content'] = $fields['text-5']['value'] ?? '';

    $data['rdtrk'] = $fields['text-6']['value'] ?? '';
    $data['aceite'] = ($fields['consent-1']['value'] ?? '') === 'checked';

    $response = send_form_rd($data);
}

function send_form_rd( $data ) {
    $api_key               = get_option( 'cird_rd_api_key' );
    $conversion_identifier = get_option( 'cird_conversion_identifier', 'formulario-qisolution' );

    $log_file = CIRD_LOG_DIR . 'cird-debug.log';


    if ( empty( $api_key ) ) {
        $message = 'API Key do RD Station não configurada. Vá em Configurações → RD Station.';
        error_log($message . PHP_EOL, 3, $log_file);
        return;
    }

    // Monta o payload no formato da API do RD Station
    $rd_payload = array(
        'event_type'   => 'CONVERSION',
        'event_family' => 'CDP',
        'payload'      => array(
            'conversion_identifier' => $conversion_identifier,
            'email'                 => $data['email'], // Email
            'name'                  => $data['nome'], // Nome
            'phone'                 => $data['telefone'], // Telefone
            'company'               => $data['instituicao'], // Instituição de Ensino
            'job_title'             => $data['cargo'], // Cargo ou Função
            'cf_nome_da_instituicao'  => $data['nome_instituicao'], // Instituição de Ensino
            'cf_quantidade_de_alunos_site' => $data['qtd_alunos'], // Quantos alunos sua instituição de ensino possui?
            'cf_mensagem' => $data['message'], // Mensagem
            'legal_bases'           => array(
                array(
                    'category' => 'communications',
                    'type'     => 'consent',
                    'status'   => $data['aceite'] ? 'granted' : 'declined', // Consent
                ),
            ),
            "traffic_source" => $data['traffic_source'],
            "traffic_medium" => $data['traffic_medium'],
            "traffic_campaign" => $data['traffic_campaign'],
            "cf_utm_term" => $data['cf_utm_term'],
            "cf_utm_content" => $data['cf_utm_content'],
            "rdtrk" => $data['rdtrk']
        ),
    );

    // Envia para o RD Station Marketing
    $response = wp_remote_post( 'https://api.rd.services/platform/conversions?api_key=' . $api_key, array(
        'headers' => array(
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
        ),
        'body'    => wp_json_encode( $rd_payload ),
        'timeout' => 15,
    ) );

    // Verifica erros de conexão
    if ( is_wp_error( $response ) ) {
        cird_log( 'Erro de conexão com RD Station: ' . $response->get_error_message() );
        return new WP_REST_Response( array(
            'success' => false,
            'message' => 'Erro de conexão com o RD Station: ' . $response->get_error_message(),
        ), 502 );
    }

    $status_code   = wp_remote_retrieve_response_code( $response );
    $response_body = json_decode( wp_remote_retrieve_body( $response ), true );

    // Log para debug
    cird_log( sprintf(
        'RD Station Response [%d]: %s | Payload enviado: %s',
        $status_code,
        wp_json_encode( $response_body ),
        wp_json_encode( $rd_payload )
    ) );

    if ( $status_code >= 200 && $status_code < 300 ) {
        return;
    }

    cird_log( sprintf(
        'Erro ao enviar para RD Station. Status: %d, Response: %s, Payload: %s',
        $status_code,
        wp_json_encode( $response_body ),
        wp_json_encode( $rd_payload )
    ) );
}