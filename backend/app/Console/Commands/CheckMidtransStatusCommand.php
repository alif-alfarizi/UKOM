<?php

namespace App\Console\Commands;

use App\Services\MidtransService;
use Illuminate\Console\Command;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;

class CheckMidtransStatusCommand extends Command
{
    protected $signature = 'midtrans:status';
    protected $description = 'Audit dan uji koneksi integrasi Midtrans Payment Gateway';

    public function handle(MidtransService $midtransService)
    {
        $this->info('====================================================');
        $this->info('      AUDIT KONEKSI & KONFIGURASI MIDTRANS          ');
        $this->info('====================================================');

        $serverKey = config('midtrans.server_key', '');
        $clientKey = config('midtrans.client_key', '');
        $isProduction = config('midtrans.is_production', false);

        $this->line('');
        $this->comment('1. Informasi Kredensial di .env:');
        $this->table(
            ['Konfigurasi', 'Nilai', 'Status'],
            [
                [
                    'MIDTRANS_SERVER_KEY',
                    $serverKey ? substr($serverKey, 0, 16) . '...' : '(kosong)',
                    $midtransService->isConfigured() ? '<info>TERKONFIGURASI</info>' : '<comment>DUMMY / BELUM DIISI</comment>',
                ],
                [
                    'MIDTRANS_CLIENT_KEY',
                    $clientKey ? substr($clientKey, 0, 16) . '...' : '(kosong)',
                    !empty($clientKey) ? '<info>ADA</info>' : '<comment>KOSONG</comment>',
                ],
                [
                    'MIDTRANS_IS_PRODUCTION',
                    $isProduction ? 'true (Production)' : 'false (Sandbox)',
                    '<info>OK</info>',
                ],
            ]
        );

        $this->line('');
        $this->comment('2. Uji Konektivitas Jaringan ke Host Midtrans:');
        $host = $isProduction ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';
        $ip = gethostbyname($host);

        if ($ip && $ip !== $host) {
            $this->info("   [✔] DNS Host {$host} teresolusi ke IP: {$ip}");
        } else {
            $this->error("   [✖] Gagal meresolusi DNS {$host}. Periksa koneksi internet.");
        }

        $this->line('');
        $this->comment('3. Uji Pembuatan Snap Token:');

        if (!$midtransService->isConfigured()) {
            $this->warn('   [!] MIDTRANS_SERVER_KEY masih berupa placeholder dummy (SB-Mid-server-TEST_SPORTSHOP_KEY).');
            $this->warn('       Sistem otomatis menggunakan Fallback Mock Popup resmi untuk pengujian internal.');
            $this->line('');
            $this->line('   <fg=cyan>Untuk menghubungkan ke Akun Sandbox Asli Midtrans:</>');
            $this->line('   1. Daftar / Login ke: https://dashboard.sandbox.midtrans.com');
            $this->line('   2. Buka menu: Settings -> Access Keys');
            $this->line('   3. Salin Server Key & Client Key ke file backend/.env:');
            $this->line('      MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxx');
            $this->line('      MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxx');
            $this->line('   4. Konfigurasikan Webhook Notification URL di dashboard Midtrans:');
            $this->line('      http://<IP_PUBLIC_ATAU_NGROK>/api/midtrans/notification');
            return Command::SUCCESS;
        }

        try {
            $params = [
                'transaction_details' => [
                    'order_id'     => 'AUDIT-' . time(),
                    'gross_amount' => 50000,
                ],
                'customer_details' => [
                    'first_name' => 'Audit Test',
                    'email'      => 'audit@sportshop.test',
                ],
            ];

            $result = Snap::createTransaction($params);

            $this->info('   [✔] BERHASIL TERSAMBUNG KE MIDTRANS!');
            $this->line("       Snap Token   : {$result->token}");
            $this->line("       Redirect URL : {$result->redirect_url}");
            $this->line('');
            $this->info('Semua konfigurasi Midtrans siap digunakan baik di Android maupun Web.');
        } catch (\Throwable $e) {
            $this->error('   [✖] Gagal menghubungi Midtrans Snap API: ' . $e->getMessage());
            $this->line('');
            $this->warn('Catatan: Periksa apakah Server Key yang dimasukkan di backend/.env sesuai dengan dashboard Sandbox Midtrans.');
        }

        return Command::SUCCESS;
    }
}
