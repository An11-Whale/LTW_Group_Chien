<?php
// Chỉ đo tham khảo trên máy chủ và DB thử riêng.
use Illuminate\Support\Facades\DB;

require __DIR__.'/http_client.php';

$clients = [];
$multi = curl_multi_init();
for ($i = 0; $i < 100; $i++) {
    $client = new Browser($i % 2 ? 'tacgia@erp.test' : 'nguoidoc@erp.test');
    $clients[] = $client;
    curl_setopt_array($client->curl, [
        CURLOPT_URL=>LOCAL.HOME.'?q=MF01', CURLOPT_HTTPGET=>true, CURLOPT_TIMEOUT=>30,
    ]);
    curl_multi_add_handle($multi, $client->curl);
}
do {
    $status = curl_multi_exec($multi, $active);
    if ($active) {
        curl_multi_select($multi, 1);
    }
} while ($active && $status === CURLM_OK);
$times = [];
$ok = 0;
$fast = 0;
foreach ($clients as $i=>$client) {
    $curl = $client->curl;
    $html = curl_multi_getcontent($curl);
    $seconds = curl_getinfo($curl, CURLINFO_TOTAL_TIME);
    $times[] = $seconds;
    if (curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200 && str_contains($html, 'Bản nháp của tôi')
        && str_contains($html, 'Soạn bài') === (bool) ($i % 2)) {
        $ok++;
        if ($seconds < 5) {
            $fast++;
        }
    }
    curl_multi_remove_handle($multi, $curl);
}
sort($times);
printf("GET ?q=MF01 | %s | %d articles | 100 sessions / 2 users | HTTP+ACL OK %d/100 | <5s %d/100 | p50 %.3fs | p90 %.3fs | max %.3fs\n",
    DB::connection()->getDriverName(), DB::table('knowledge_articles')->count(), $ok, $fast, $times[49], $times[89], $times[99]);
verify($ok === 100, 'M25 100 phiên trên hai tài khoản thử, không dùng làm SLA');
