<?php

namespace App\Training;

/**
 * Kiểm tra DAG dùng lại cho task, cây tài liệu và BoM/config.
 * Dùng Kahn O(V+E), không dùng đệ quy không giới hạn với input người dùng.
 */
final class DependencyGraph
{
    public static function inspect(array $ids, array $edges): array
    {
        $issues = [];
        $unique = array_values(array_unique($ids));
        if (count($unique) !== count($ids)) $issues[] = 'Mã node bị trùng.';
        $degrees = array_fill_keys($unique, 0);
        $children = array_fill_keys($unique, []);
        $seen = [];
        foreach ($edges as [$from, $to]) {
            if (!array_key_exists($from, $degrees) || !array_key_exists($to, $degrees)) {
                $issues[] = 'Cạnh tham chiếu node không tồn tại: '.$from.' → '.$to;
                continue;
            }
            $key = json_encode([$from, $to], JSON_THROW_ON_ERROR);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $children[$from][] = $to;
            $degrees[$to]++;
        }
        $queue = array_keys(array_filter($degrees, fn ($n) => $n === 0));
        $order = [];
        for ($i = 0; $i < count($queue); $i++) {
            $node = $queue[$i];
            $order[] = (string)$node; // PHP có thể ép key "1" thành int; ID output vẫn là string.
            foreach ($children[$node] as $child) if (--$degrees[$child] === 0) $queue[] = $child;
        }
        if (count($order) !== count($unique)) $issues[] = 'Phát hiện vòng phụ thuộc; không được công bố cấu trúc này.';
        return ['order' => $order, 'issues' => $issues];
    }
}
