<?php
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();
return [
    'debug'  => false,
    'api' => [
        'basicAuth' => true,
    ],
    'beebmx.scheduler' => [
        'timezone' => 'Europe/London',
        'schedule' => function (\Beebmx\KirbScheduler\Schedule $schedule) {
            $schedule->call(function () {
                $secret = $_ENV['GIT_CONTENT_CRON_HOOKS_SECRET'] ?? null;
                if (!is_string($secret) || $secret === '') {
                    throw new \RuntimeException('GIT_CONTENT_CRON_HOOKS_SECRET is not configured');
                }

                $ch = curl_init('https://chrispymm.co.uk/git-content/push');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret]),
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);

                $response = curl_exec($ch);
                $error = curl_error($ch);
                $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                curl_close($ch);

                if ($response === false) {
                    throw new \RuntimeException("Git content push request failed: $error");
                }

                if ($status < 200 || $status >= 300) {
                    throw new \RuntimeException("Git content push returned HTTP $status");
                }
            })->hourly()->name('git-content-push');
        },
    ],
    'node' => '/usr/bin/node'
];
