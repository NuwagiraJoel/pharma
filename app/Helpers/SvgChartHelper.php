<?php

namespace App\Helpers;

class SvgChartHelper
{
    /**
     * Generate a line chart SVG
     */
    public static function lineChart(array $data, array $options = []): string
    {
        $width = $options['width'] ?? 800;
        $height = $options['height'] ?? 400;
        $padding = $options['padding'] ?? 60;
        $colors = $options['colors'] ?? ['#3B82F6', '#22C55E'];
        $labels = $options['labels'] ?? [];
        $showGrid = $options['showGrid'] ?? true;
        $currencySymbol = $options['currencySymbol'] ?? '';

        $chartWidth = $width - ($padding * 2);
        $chartHeight = $height - ($padding * 2);

        // Calculate max values for scaling
        $maxValue = 0;
        foreach ($data as $dataset) {
            if (isset($dataset['data']) && !empty($dataset['data'])) {
                $datasetMax = max($dataset['data']);
                if ($datasetMax > $maxValue) {
                    $maxValue = $datasetMax;
                }
            }
        }
        $maxValue = $maxValue > 0 ? $maxValue * 1.1 : 100; // Add 10% padding

        // Generate SVG
        $bgColor = $options['backgroundColor'] ?? 'white';
        $textColor = $options['textColor'] ?? '#374151';
        $gridColor = $options['gridColor'] ?? '#E5E7EB';
        
        $svg = '<svg width="' . $width . '" height="' . $height . '" xmlns="http://www.w3.org/2000/svg">';
        
        // Background
        $svg .= '<rect width="' . $width . '" height="' . $height . '" fill="' . $bgColor . '"/>';

        // Grid lines
        if ($showGrid) {
            $gridLines = 5;
            for ($i = 0; $i <= $gridLines; $i++) {
                $y = $padding + ($chartHeight / $gridLines) * $i;
                $value = $maxValue - ($maxValue / $gridLines) * $i;
                $svg .= '<line x1="' . $padding . '" y1="' . $y . '" x2="' . ($width - $padding) . '" y2="' . $y . '" stroke="' . $gridColor . '" stroke-width="1"/>';
                $svg .= '<text x="' . ($padding - 10) . '" y="' . ($y + 4) . '" font-size="10" fill="' . $textColor . '" text-anchor="end">' . number_format($value, 0) . '</text>';
            }
        }

        // Draw each dataset
        foreach ($data as $index => $dataset) {
            $color = $colors[$index % count($colors)] ?? '#3B82F6';
            $points = [];
            $fillPoints = [];

            if (isset($dataset['data']) && count($dataset['data']) > 0) {
                $pointCount = count($dataset['data']);
                // Handle single point case
                $pointSpacing = $pointCount > 1 ? $chartWidth / ($pointCount - 1) : 0;

                foreach ($dataset['data'] as $i => $value) {
                    $x = $padding + ($i * $pointSpacing);
                    $y = $padding + $chartHeight - (($value / $maxValue) * $chartHeight);
                    $points[] = $x . ',' . $y;
                    $fillPoints[] = $x . ',' . $y;
                }

                // Fill area
                if (isset($dataset['fill']) && $dataset['fill']) {
                    $fillColor = self::hexToRgba($color, 0.1);
                    $fillPath = 'M' . $padding . ',' . ($padding + $chartHeight);
                    $fillPath .= ' L' . implode(' L', $fillPoints);
                    $fillPath .= ' L' . ($padding + ($pointCount - 1) * $pointSpacing) . ',' . ($padding + $chartHeight) . ' Z';
                    $svg .= '<path d="' . $fillPath . '" fill="' . $fillColor . '"/>';
                }

                // Line
                $path = 'M' . implode(' L', $points);
                $svg .= '<path d="' . $path . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>';

                // Points
                foreach ($fillPoints as $point) {
                    list($px, $py) = explode(',', $point);
                    $svg .= '<circle cx="' . $px . '" cy="' . $py . '" r="3" fill="' . $color . '"/>';
                }
            }
        }

        // X-axis labels
        if (!empty($labels)) {
            $labelCount = count($labels);
            $labelSpacing = $chartWidth / max(1, $labelCount - 1);
            foreach ($labels as $i => $label) {
                $x = $padding + ($i * $labelSpacing);
                $svg .= '<text x="' . $x . '" y="' . ($height - $padding + 20) . '" font-size="10" fill="' . $textColor . '" text-anchor="middle">' . htmlspecialchars($label) . '</text>';
            }
        }

        // Legend
        if (isset($options['legend']) && !empty($options['legend'])) {
            $legendY = 20;
            foreach ($options['legend'] as $i => $legendItem) {
                $color = $colors[$i % count($colors)] ?? '#3B82F6';
                $x = $width - 200 + ($i * 100);
                $svg .= '<rect x="' . $x . '" y="' . $legendY . '" width="12" height="12" fill="' . $color . '"/>';
                $svg .= '<text x="' . ($x + 18) . '" y="' . ($legendY + 9) . '" font-size="11" fill="' . $textColor . '">' . htmlspecialchars($legendItem) . '</text>';
            }
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Generate a doughnut/pie chart SVG
     */
    public static function doughnutChart(array $data, array $options = []): string
    {
        $width = $options['width'] ?? 500;
        $height = $options['height'] ?? 500;
        $colors = $options['colors'] ?? ['#3B82F6', '#22C55E', '#EAB308', '#EF4444', '#A855F7', '#EC4899', '#FB923C', '#0EA5E9'];
        $innerRadius = $options['innerRadius'] ?? 0.6; // 60% of radius
        $showLabels = $options['showLabels'] ?? true;
        $currencySymbol = $options['currencySymbol'] ?? '';

        $centerX = $width / 2;
        $centerY = $height / 2;
        $radius = min($width, $height) / 2 - 40;
        $innerRadiusValue = $radius * $innerRadius;

        // Calculate total
        $total = array_sum(array_column($data, 'value'));

        $bgColor = $options['backgroundColor'] ?? 'white';
        $textColorLight = $options['textColorLight'] ?? '#6B7280';
        
        if ($total == 0) {
            return '<svg width="' . $width . '" height="' . $height . '" xmlns="http://www.w3.org/2000/svg"><rect width="' . $width . '" height="' . $height . '" fill="' . $bgColor . '"/><text x="50%" y="50%" text-anchor="middle" font-size="14" fill="' . $textColorLight . '">No data available</text></svg>';
        }

        $bgColor = $options['backgroundColor'] ?? 'white';
        $textColor = $options['textColor'] ?? '#374151';
        $textColorLight = $options['textColorLight'] ?? '#6B7280';
        
        $svg = '<svg width="' . $width . '" height="' . $height . '" xmlns="http://www.w3.org/2000/svg">';
        $svg .= '<rect width="' . $width . '" height="' . $height . '" fill="' . $bgColor . '"/>';

        $currentAngle = -90; // Start from top
        $index = 0;

        foreach ($data as $item) {
            $value = $item['value'] ?? 0;
            $label = $item['label'] ?? '';
            $color = $colors[$index % count($colors)] ?? '#3B82F6';

            $percentage = ($value / $total) * 100;
            $angle = ($value / $total) * 360;

            // Calculate arc path
            $startAngle = $currentAngle;
            $endAngle = $currentAngle + $angle;

            $startAngleRad = deg2rad($startAngle);
            $endAngleRad = deg2rad($endAngle);

            $x1 = $centerX + $radius * cos($startAngleRad);
            $y1 = $centerY + $radius * sin($startAngleRad);
            $x2 = $centerX + $radius * cos($endAngleRad);
            $y2 = $centerY + $radius * sin($endAngleRad);

            $x1Inner = $centerX + $innerRadiusValue * cos($startAngleRad);
            $y1Inner = $centerY + $innerRadiusValue * sin($startAngleRad);
            $x2Inner = $centerX + $innerRadiusValue * cos($endAngleRad);
            $y2Inner = $centerY + $innerRadiusValue * sin($endAngleRad);

            $largeArc = $angle > 180 ? 1 : 0;

            // Outer arc
            $outerArc = "M $centerX $centerY L $x1 $y1 A $radius $radius 0 $largeArc 1 $x2 $y2 Z";
            // Inner arc (reverse)
            $innerArc = "M $centerX $centerY L $x2Inner $y2Inner A $innerRadiusValue $innerRadiusValue 0 $largeArc 0 $x1Inner $y1Inner Z";

            // Combine for doughnut segment
            $path = $outerArc . ' ' . $innerArc;

            $svg .= '<path d="' . $path . '" fill="' . $color . '" stroke="white" stroke-width="2"/>';

            // Label on segment
            if ($showLabels && $percentage > 5) {
                $labelAngle = $currentAngle + ($angle / 2);
                $labelAngleRad = deg2rad($labelAngle);
                $labelRadius = ($radius + $innerRadiusValue) / 2;
                $labelX = $centerX + $labelRadius * cos($labelAngleRad);
                $labelY = $centerY + $labelRadius * sin($labelAngleRad);

                $svg .= '<text x="' . $labelX . '" y="' . $labelY . '" font-size="11" fill="white" text-anchor="middle" dominant-baseline="middle" font-weight="bold">' . number_format($percentage, 1) . '%</text>';
            }

            $currentAngle += $angle;
            $index++;
        }

        // Center text (total)
        $svg .= '<text x="' . $centerX . '" y="' . ($centerY - 5) . '" font-size="16" fill="' . $textColor . '" text-anchor="middle" font-weight="bold">Total</text>';
        $svg .= '<text x="' . $centerX . '" y="' . ($centerY + 15) . '" font-size="14" fill="' . $textColorLight . '" text-anchor="middle">' . $currencySymbol . number_format($total, 2) . '</text>';

        // Legend
        $legendStartY = $height - (ceil(count($data) / 2) * 30) - 10;
        $legendX = 20;
        $legendItemHeight = 30;
        $itemsPerRow = 2;
        $itemWidth = ($width - 40) / $itemsPerRow;

        foreach ($data as $i => $item) {
            $row = floor($i / $itemsPerRow);
            $col = $i % $itemsPerRow;
            $x = $legendX + ($col * $itemWidth);
            $y = $legendStartY + ($row * $legendItemHeight);

            $color = $colors[$i % count($colors)] ?? '#3B82F6';
            $label = $item['label'] ?? '';
            $value = $item['value'] ?? 0;

            $svg .= '<rect x="' . $x . '" y="' . ($y - 10) . '" width="12" height="12" fill="' . $color . '"/>';
            $svg .= '<text x="' . ($x + 18) . '" y="' . ($y - 2) . '" font-size="11" fill="' . $textColor . '">' . htmlspecialchars($label) . '</text>';
            $svg .= '<text x="' . ($x + 18) . '" y="' . ($y + 10) . '" font-size="10" fill="' . $textColorLight . '">' . $currencySymbol . number_format($value, 2) . '</text>';
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Convert hex color to rgba
     */
    private static function hexToRgba(string $hex, float $alpha = 1.0): string
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return "rgba($r, $g, $b, $alpha)";
    }
}

