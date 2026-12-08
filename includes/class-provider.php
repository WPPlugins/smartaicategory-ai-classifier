<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class smart_ai_category_classifier_Provider {
    private const PROVIDERS = array( 'openai', 'openrouter', 'anthropic', 'gemini', 'mistral', 'ollama' );

    public static function get_model() {
        $model = trim( (string) get_option( 'smart_ai_category_classifier_model', 'gpt-4o-mini' ) );
        if ( '' === $model ) {
            $model = 'gpt-4o-mini';
        }

        return wp_html_excerpt( sanitize_text_field( $model ), 100, '' );
    }

    public static function get_provider() {
        $provider = get_option( 'smart_ai_category_classifier_provider', 'openai' );
        return in_array( $provider, self::PROVIDERS, true ) ? $provider : 'openai';
    }

    public static function ask( $prompt, ?string $provider = null ) {
        $provider = $provider ?? self::get_provider();
        if ( ! self::has_credentials( $provider ) ) {
            return '';
        }

        switch ( $provider ) {
            case 'openai':
                // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- OpenAI is an explicitly configured documented provider.
                return self::chat_provider( 'https://api.openai.com/v1/chat/completions', $prompt, $provider );
            case 'openrouter':
                // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- OpenRouter is an explicitly configured documented provider.
                return self::chat_provider( 'https://openrouter.ai/api/v1/chat/completions', $prompt, $provider );
            case 'mistral':
                // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Mistral is an explicitly configured documented provider.
                return self::chat_provider( 'https://api.mistral.ai/v1/chat/completions', $prompt, $provider );
            case 'anthropic':
                return self::call_anthropic( $prompt );
            case 'gemini':
                return self::call_gemini( $prompt );
            case 'ollama':
                return self::call_ollama( $prompt );
            default:
                // Never send a prompt to a different service for an unknown provider.
                return '';
        }
    }

    private static function chat_provider( string $url, $prompt, string $provider ) {
        $headers = array( 'Authorization' => 'Bearer ' . self::get_api_key( $provider ) );
        if ( 'openrouter' === $provider ) {
            $headers['HTTP-Referer'] = home_url();
            $headers['X-Title']      = get_bloginfo( 'name' );
            $model                   = self::get_model();
        } else {
            // Preserve the models used by the existing OpenAI and Mistral integrations.
            $model = 'mistral' === $provider ? 'mistral-large-latest' : 'gpt-4o-mini';
        }

        $data = self::request(
            $provider,
            $url,
            $headers,
            array(
                'model'       => $model,
                'messages'    => array( array( 'role' => 'user', 'content' => $prompt ) ),
                'temperature' => 0.1,
            )
        );

        return self::response_text( $provider, $data, $data['choices'][0]['message']['content'] ?? null );
    }

    private static function call_anthropic( $prompt ) {
        $data = self::request(
            'anthropic',
            // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Anthropic is an explicitly configured documented provider.
            'https://api.anthropic.com/v1/messages',
            array( 'x-api-key' => self::get_api_key( 'anthropic' ), 'anthropic-version' => '2023-06-01' ),
            array(
                'model'      => self::get_model(),
                'max_tokens' => 100,
                'messages'   => array( array( 'role' => 'user', 'content' => $prompt ) ),
            )
        );

        return self::response_text( 'anthropic', $data, $data['content'][0]['text'] ?? null );
    }

    private static function call_gemini( $prompt ) {
        $data = self::request(
            'gemini',
            // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Gemini is an explicitly configured documented provider.
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent',
            array( 'x-goog-api-key' => self::get_api_key( 'gemini' ) ),
            array( 'contents' => array( array( 'parts' => array( array( 'text' => $prompt ) ) ) ) )
        );

        return self::response_text( 'gemini', $data, $data['candidates'][0]['content']['parts'][0]['text'] ?? null );
    }

    private static function call_ollama( $prompt ) {
        $endpoint = get_option( 'smart_ai_category_classifier_ollama_endpoint', '' );
        if ( '' === $endpoint || false === $endpoint ) {
            $endpoint = 'http://localhost:11434/api/generate';
        }

        // A local/private host is intentional for Ollama. Only a trusted admin may configure this option.
        $parts = is_string( $endpoint ) ? wp_parse_url( $endpoint ) : false;
        if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) ) {
            return '';
        }

        $data = self::request(
            'ollama',
            $endpoint,
            array(),
            array( 'model' => self::get_model(), 'prompt' => $prompt, 'stream' => false ),
            120
        );

        return self::response_text( 'ollama', $data, $data['response'] ?? null );
    }

    private static function request( string $provider, string $url, array $headers, array $payload, int $timeout = 60 ): ?array {
        $body = wp_json_encode( $payload );
        if ( false === $body ) {
            self::record_status( $provider, 'error', __( 'Could not encode the API request.', 'smartaicategory-ai-classifier' ) );
            return null;
        }

        $headers['Content-Type'] = 'application/json';
        $response = wp_remote_post(
            $url,
            array(
                'headers'     => $headers,
                'body'        => $body,
                'timeout'     => $timeout,
                'redirection' => 0,
            )
        );

        if ( is_wp_error( $response ) ) {
            self::record_status( $provider, 'error', __( 'API connection failed.', 'smartaicategory-ai-classifier' ) );
            return null;
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $ok   = $code >= 200 && $code < 300;
        if ( ! $ok ) {
            self::record_status( $provider, 'error', sprintf( 'HTTP %d', $code ) );
            return null;
        }

        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $data ) || isset( $data['error'] ) ) {
            self::record_status( $provider, 'error', __( 'Invalid API response.', 'smartaicategory-ai-classifier' ) );
            return null;
        }

        return $data;
    }

    private static function response_text( string $provider, ?array $data, $text ): string {
        if ( null === $data ) {
            return '';
        }
        if ( ! is_string( $text ) ) {
            self::record_status( $provider, 'error', __( 'Unexpected API response format.', 'smartaicategory-ai-classifier' ) );
            return '';
        }
        return trim( $text );
    }

    /** Record only internal status messages; never pass remote bodies, URLs, prompts or credentials. */
    private static function record_status( string $provider, string $level, string $message ): void {
        if ( ! in_array( $provider, self::PROVIDERS, true ) ) {
            return;
        }
        if ( 'error' !== $level ) {
            return;
        }
        $dedupe_key = 'smart_ai_provider_error_' . md5( $provider . ':' . $message );
        if ( get_transient( $dedupe_key ) ) {
            return;
        }
        set_transient( $dedupe_key, 1, 5 * MINUTE_IN_SECONDS );
        smart_ai_category_classifier_Logger::log( sprintf( '[%s] %s', $provider, $message ), $level );

        $uploads = wp_upload_dir( null, false );
        if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
            return;
        }

        // Keep the historical relative directory and filenames used by admin/views/logs.php.
        $dir = trailingslashit( $uploads['basedir'] ) . 'smart_ai_category_classifier/logs';
        if ( ! wp_mkdir_p( $dir ) || ! self::install_log_guards( $dir ) ) {
            return;
        }

        $line = sprintf( "[%s] [%s] %s\n", current_time( 'mysql' ), strtoupper( $level ), $message );
        $filesystem = self::get_filesystem();
        if ( ! $filesystem ) {
            return;
        }
        $file = $dir . '/' . $provider . '.log';
        $existing = $filesystem->exists( $file ) ? (string) $filesystem->get_contents( $file ) : '';
        $filesystem->put_contents( $file, $existing . $line, FS_CHMOD_FILE );
    }

    private static function install_log_guards( string $dir ): bool {
        $guards = array(
            '.htaccess'  => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n",
            'web.config' => "<?xml version=\"1.0\"?>\n<configuration><system.webServer><security><authorization><clear/><add accessType=\"Deny\" users=\"*\"/></authorization></security></system.webServer></configuration>\n",
        );
        foreach ( $guards as $name => $content ) {
            $path = $dir . '/' . $name;
            // Do not overwrite server rules maintained by the site administrator.
            $filesystem = self::get_filesystem();
            if ( $filesystem && ! $filesystem->exists( $path ) && ! $filesystem->put_contents( $path, $content, FS_CHMOD_FILE ) ) {
                return false;
            }
        }
        return true;
    }

    private static function get_filesystem() {
        global $wp_filesystem;
        if ( is_object( $wp_filesystem ) ) {
            return $wp_filesystem;
        }
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        return WP_Filesystem() ? $wp_filesystem : null;
    }

    private static function get_api_key( string $provider ): string {
        if ( 'ollama' === $provider || ! in_array( $provider, self::PROVIDERS, true ) ) {
            return '';
        }
        return (string) get_option( 'smart_ai_category_classifier_' . $provider . '_api_key', '' );
    }

    public static function has_credentials( ?string $provider = null ): bool {
        $provider = $provider ?? self::get_provider();
        if ( 'ollama' === $provider ) {
            return '' !== trim( (string) get_option( 'smart_ai_category_classifier_ollama_endpoint', '' ) );
        }
        return '' !== trim( self::get_api_key( $provider ) );
    }

    public static function missing_credentials_message( string $provider ): string {
        return 'ollama' === $provider
            ? __( 'Le point d’accès Ollama n’est pas configuré. Ce fournisseur a été ignoré.', 'smartaicategory-ai-classifier' )
            : sprintf(
                /* translators: %s: AI provider name. */
                __( 'Aucune clé API n’est configurée pour %s. Ce fournisseur a été ignoré.', 'smartaicategory-ai-classifier' ),
                ucfirst( $provider )
            );
    }

    public static function test_connection( string $provider ): array {
        if ( ! self::has_credentials( $provider ) ) {
            return array(
                'success' => false,
                'skipped' => true,
                'message' => self::missing_credentials_message( $provider ),
            );
        }
        try {
            $message = trim( (string) self::ask( 'Reply only with the word OK', $provider ) );
            return array( 'success' => '' !== $message, 'message' => $message );
        } catch ( \Throwable $e ) {
            $message = __( 'Connection test failed.', 'smartaicategory-ai-classifier' );
            smart_ai_category_classifier_Logger::log( $message, 'error' );
            return array( 'success' => false, 'message' => $message );
        }
    }
}
