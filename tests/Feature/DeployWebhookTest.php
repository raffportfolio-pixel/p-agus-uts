<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeployWebhookTest extends TestCase
{
    public function test_webhook_rejects_get_and_unconfigured_token(): void
    {
        $script = base_path('public/deploy-webhook.php');
        $this->assertFileExists($script);

        $getOutput = $this->runWebhookCli(['REQUEST_METHOD' => 'GET']);
        $this->assertSame('error', $getOutput['status'] ?? null);
        $this->assertStringContainsString('Method not allowed', $getOutput['message'] ?? '');

        // Pada environment lokal/CI, DEPLOY_WEBHOOK_TOKEN tidak diisi sehingga wajib fail-closed (503) atau 403 jika terisi
        $postOutput = $this->runWebhookCli(['REQUEST_METHOD' => 'POST']);
        $this->assertSame('error', $postOutput['status'] ?? null);
    }

    /**
     * @param  array<string, string>  $serverVars
     * @return array<string, mixed>
     */
    private function runWebhookCli(array $serverVars): array
    {
        $assignments = '';
        foreach ($serverVars as $k => $v) {
            $assignments .= sprintf('$_SERVER[%s] = %s; ', var_export($k, true), var_export($v, true));
        }

        $code = $assignments . 'require ' . var_export(base_path('public/deploy-webhook.php'), true) . ';';
        $cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code);
        $raw = shell_exec($cmd);

        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
