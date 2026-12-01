<?php
declare(strict_types=1);

namespace Kho;

final class BieuTuong
{
    public static function ve(string $name, int $size = 18): string
    {
        $path = match ($name) {
            'Home' => 'm3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z',
            'FileText' => 'M6 3h8l4 4v14H6zM14 3v5h4M9 12h6m-6 4h6',
            'PackageCheck' => 'm3 7 9-5 9 5v6m-18-6v10l9 5v-10m-9-5 9 5 9-5m-5 11 2 2 4-5',
            'Download' => 'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5',
            'Upload' => 'M12 16V4m-5 5 5-5 5 5M4 16v5h16v-5',
            'Boxes' => 'm12 2 9 5v10l-9 5-9-5V7zM3 7l9 5 9-5M12 12v10',
            'Calendar' => 'M3 5h18v16H3zM7 3v4m10-4v4M3 10h18',
            'ClipboardCheck' => 'M8 5H4v16h16V5h-4M8 3h8v5H8zm0 12 3 3 5-5',
            'ShieldCheck' => 'm12 2 8 3v6c0 5-4 9-8 11-4-2-8-6-8-11V5zm-4 10 3 3 5-5',
            'MapPin' => 'M20 10c0 5-8 11-8 11s-8-6-8-11a8 8 0 1 1 16 0zm-5 0a3 3 0 1 0-6 0 3 3 0 0 0 6 0z',
            'BarChart3', 'LayoutDashboard' => 'M4 19V5m0 14h17M9 16v-4m4 4V8m4 8v-6',
            'Users', 'User' => 'M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2m11-13a4 4 0 1 0-8 0 4 4 0 0 0 8 0z',
            'Eye' => 'M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6Zm13 0a3 3 0 1 0-6 0 3 3 0 0 0 6 0z',
            'Pencil' => 'm4 16-1 5 5-1L20 8l-4-4zM14 6l4 4',
            'Trash' => 'M3 6h18M8 6V3h8v3M6 6l1 15h10l1-15M10 10v7m4-7v7',
            'Lock' => 'M5 10h14v11H5zm3 0V6a4 4 0 0 1 8 0v4',
            'Search' => 'm21 21-5-5m2-6a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
            'Alert' => 'm12 3 10 17H2zm0 6v4m0 3h.01',
            'Clock' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zm-10-6v6l4 2',
            default => 'm5 12 4 4L19 6',
        };
        return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' . $path . '"/></svg>';
    }
}
