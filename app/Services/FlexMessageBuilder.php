<?php

namespace App\Services;

use App\Models\Setting;

class FlexMessageBuilder
{
    private const HEADER_IMAGE = 'https://cdns.yellow-idea.com/moph/20250602/moph-flex-header-1.png';

    private const STATUS = [
        'SUCCESS' => [
            'bgColor'    => '#16a34a',   // เขียวเข้ม header
            'lightBg'    => '#f0fdf4',   // เขียวอ่อน summary box
            'borderColor'=> '#22c55e',
            'textColor'  => '#14532d',
            'iconBg'     => '#dcfce7',
            'accentText' => '#15803d',
            'icon'       => '✅',
            'title'      => 'เบิกจ่ายสำเร็จ',
            'subtitle'   => 'Supply Completed',
            'statusText' => 'จ่ายพัสดุเรียบร้อยแล้ว',
            'label'      => 'เบิกจ่ายพัสดุเรียบร้อยแล้ว',
        ],
        'ORDER' => [
            'bgColor'    => '#ea580c',
            'lightBg'    => '#fff7ed',
            'borderColor'=> '#f97316',
            'textColor'  => '#7c2d12',
            'iconBg'     => '#ffedd5',
            'accentText' => '#c2410c',
            'icon'       => '⏳',
            'title'      => 'รอการจัดเบิก',
            'subtitle'   => 'Processing Order',
            'statusText' => 'อยู่ระหว่างดำเนินการ',
            'label'      => 'กำลังจัดออเดอร์ กรุณารอ',
        ],
        'CANCEL' => [
            'bgColor'    => '#4b5563',
            'lightBg'    => '#f9fafb',
            'borderColor'=> '#9ca3af',
            'textColor'  => '#1f2937',
            'iconBg'     => '#f1f5f9',
            'accentText' => '#374151',
            'icon'       => '❌',
            'title'      => 'ยกเลิกการเบิก',
            'subtitle'   => 'Order Cancelled',
            'statusText' => 'ยกเลิกรายการเบิกจ่าย',
            'label'      => 'ยกเลิกการเบิกพัสดุ',
        ],
    ];

    /* ===================================================================
     |  BUILD — Order Notification Flex Bubble
     |
     |  @param $resendAt  หากไม่ใช่ null จะแทรก resend banner + เปลี่ยน footer
     |                    เพื่อให้ payload ต่างจากการส่งครั้งก่อน (bypass dedup)
     | ================================================================= */
    public function build(string $status, array $orderData, array $items, ?string $resendAt = null): array
    {
        $cfg          = self::STATUS[$status] ?? self::STATUS['ORDER'];
        $hospitalName = Setting::get('hospital_name', 'โรงพยาบาล');
        $bodyContents = [];

        // ── Resend banner (เฉพาะการส่งซ้ำ) ──────────────────────────────
        if ($resendAt !== null) {
            $bodyContents[] = [
                'type'  => 'text',
                'text'  => '🔄 ส่งซ้ำโดยผู้ดูแล ' . $resendAt,
                'size'  => 'xs',
                'color' => '#854d0e',
                'align' => 'center',
                'wrap'  => true,
            ];
            $bodyContents[] = ['type' => 'separator', 'margin' => 'md'];
        }

        // ── รายการพัสดุ ──────────────────────────────────────────────────
        if (!empty($items)) {
            $count = count($items);
            $bodyContents[] = [
                'type'  => 'text',
                'text'  => "📦 รายการพัสดุ ({$count} รายการ)",
                'size'  => 'xs',
                'color' => '#9CA3AF',
            ];
            $itemLines = [];
            foreach (array_slice($items, 0, 5) as $item) {
                $name = trim($item['sup_name'] ?? '');
                $unit = trim($item['unit_name'] ?? '');
                $itemLines[] = '• ' . $name . ($unit ? " ({$unit})" : '');
            }
            if ($count > 5) {
                $itemLines[] = '+ อีก ' . ($count - 5) . ' รายการ';
            }
            $bodyContents[] = [
                'type'   => 'text',
                'text'   => implode("\n", $itemLines),
                'size'   => 'sm',
                'color'  => '#111827',
                'wrap'   => true,
                'margin' => 'xs',
            ];
            $bodyContents[] = ['type' => 'separator', 'margin' => 'md'];
        }

        // ── ผู้เบิก ──────────────────────────────────────────────────────
        $byName = trim($orderData['order_by_name'] ?? '');
        if ($byName !== '') {
            $bodyContents[] = ['type' => 'text', 'text' => '👤 ผู้เบิก', 'size' => 'xs', 'color' => '#9CA3AF'];
            $bodyContents[] = ['type' => 'text', 'text' => $byName, 'size' => 'sm', 'color' => '#111827', 'margin' => 'xs', 'wrap' => true];
            if (!empty($orderData['order_by_position'])) {
                $bodyContents[] = ['type' => 'text', 'text' => trim($orderData['order_by_position']), 'size' => 'xs', 'color' => '#6B7280', 'wrap' => true];
            }
            $bodyContents[] = ['type' => 'separator', 'margin' => 'md'];
        }

        // ── กลุ่มงาน ─────────────────────────────────────────────────────
        $dept = trim($orderData['order_from_depart'] ?? '');
        if ($dept !== '') {
            $bodyContents[] = ['type' => 'text', 'text' => '🏢 กลุ่มงาน', 'size' => 'xs', 'color' => '#9CA3AF'];
            $bodyContents[] = ['type' => 'text', 'text' => $dept, 'size' => 'sm', 'color' => '#111827', 'margin' => 'xs', 'wrap' => true];
            $bodyContents[] = ['type' => 'separator', 'margin' => 'md'];
        }

        // ── วัตถุประสงค์ (เฉพาะมีค่า) ────────────────────────────────────
        $reason = trim($orderData['order_for'] ?? '');
        if ($reason !== '' && $reason !== '-') {
            $bodyContents[] = ['type' => 'text', 'text' => '🎯 วัตถุประสงค์', 'size' => 'xs', 'color' => '#9CA3AF'];
            $bodyContents[] = ['type' => 'text', 'text' => $reason, 'size' => 'sm', 'color' => '#111827', 'margin' => 'xs', 'wrap' => true];
            $bodyContents[] = ['type' => 'separator', 'margin' => 'md'];
        }

        // ── วันที่เบิก ────────────────────────────────────────────────────
        $date = trim($orderData['order_date_time'] ?? '');
        if ($date !== '') {
            $bodyContents[] = ['type' => 'text', 'text' => '📅 วันที่เบิก', 'size' => 'xs', 'color' => '#9CA3AF'];
            $bodyContents[] = ['type' => 'text', 'text' => $date, 'size' => 'sm', 'color' => '#111827', 'margin' => 'xs'];
        }

        // ── ผู้รับพัสดุ (เฉพาะ SUCCESS ที่มีค่า) ──────────────────────────
        $receiver = trim($orderData['receive_hr_name'] ?? '');
        if ($receiver !== '') {
            $bodyContents[] = ['type' => 'separator', 'margin' => 'md'];
            $bodyContents[] = ['type' => 'text', 'text' => '📬 ผู้รับพัสดุ', 'size' => 'xs', 'color' => '#9CA3AF'];
            $bodyContents[] = ['type' => 'text', 'text' => $receiver, 'size' => 'sm', 'color' => '#111827', 'margin' => 'xs', 'wrap' => true];
        }

        // ── สร้าง bubble แบบ flat structure (ทดสอบแล้วผ่าน) ───────────────
        return [
            'type' => 'bubble',
            'size' => 'mega',

            // Header — สีตามสถานะ + icon + title + ORDER ID
            'header' => [
                'type'            => 'box',
                'layout'          => 'vertical',
                'backgroundColor' => $cfg['bgColor'],
                'paddingAll'      => '16px',
                'contents'        => [
                    [
                        'type'   => 'text',
                        'text'   => $cfg['icon'] . ' ' . $cfg['title'],
                        'size'   => 'lg',
                        'weight' => 'bold',
                        'color'  => '#FFFFFF',
                        'wrap'   => false,
                    ],
                    [
                        'type'   => 'text',
                        'text'   => $orderData['order_id'] ?? '-',
                        'size'   => 'sm',
                        'color'  => '#FFFFFFCC',
                        'margin' => 'xs',
                    ],
                ],
            ],

            // Body — รายละเอียดเป็น text rows มี separator คั่นแต่ละ section
            'body' => [
                'type'       => 'box',
                'layout'     => 'vertical',
                'spacing'    => 'sm',
                'paddingAll' => '16px',
                'contents'   => $bodyContents,
            ],

            // Footer — Asset Notify • ชื่อโรงพยาบาล
            'footer' => [
                'type'       => 'box',
                'layout'     => 'vertical',
                'paddingAll' => '10px',
                'contents'   => [[
                    'type'  => 'text',
                    'text'  => 'Asset Notify • ' . $hospitalName,
                    'size'  => 'xs',
                    'color' => '#9CA3AF',
                    'align' => 'center',
                    'wrap'  => true,
                ]],
            ],
        ];
    }

    /**
     * ตรวจ URL ของภาพว่าใช้กับ LINE Flex ได้ไหม
     * LINE spec: HTTPS เท่านั้น, ไฟล์ PNG/JPG, max 1000 chars
     */
    private function isValidImageUrl(string $url): bool
    {
        if ($url === '' || strlen($url) > 1000) return false;
        if (!str_starts_with($url, 'https://')) return false;
        // ตัด query string ออกก่อนตรวจนามสกุล
        $path = strtolower(parse_url($url, PHP_URL_PATH) ?? '');
        return str_ends_with($path, '.png') || str_ends_with($path, '.jpg') || str_ends_with($path, '.jpeg');
    }

    /* ── Resend banner — แถบสีเหลืองบอกว่าส่งซ้ำ (ทำให้ payload ต่างจากเดิม) */
    private function resendBanner(string $resendAt): array
    {
        return [
            'type'            => 'box',
            'layout'          => 'horizontal',
            'backgroundColor' => '#fef9c3',
            'paddingTop'      => '7px',
            'paddingBottom'   => '7px',
            'paddingStart'    => '14px',
            'paddingEnd'      => '14px',
            'alignItems'      => 'center',
            'contents'        => [
                [
                    'type'  => 'text',
                    'text'  => '🔄',
                    'size'  => 'sm',
                    'flex'  => 0,
                ],
                [
                    'type'         => 'text',
                    'text'         => 'ส่งซ้ำโดยผู้ดูแลระบบ  •  ' . $resendAt,
                    'size'         => 'xs',
                    'color'        => '#854d0e',
                    'flex'         => 1,
                    'paddingStart' => '6px',
                    'wrap'         => false,
                ],
            ],
        ];
    }

    /* ── Status header block — 2-row layout (icon+title / ORDER ID badge) */
    private function statusHeader(array $cfg, array $orderData): array
    {
        return [
            'type'            => 'box',
            'layout'          => 'vertical',
            'backgroundColor' => $cfg['bgColor'],
            'paddingAll'      => '18px',
            'spacing'         => 'md',
            'contents'        => [

                // ── แถวบน: icon วงกลม + ชื่อสถานะ + subtitle ─────────
                [
                    'type'       => 'box',
                    'layout'     => 'horizontal',
                    'alignItems' => 'center',
                    'contents'   => [
                        // วงกลม icon ใหญ่ขึ้น
                        [
                            'type'            => 'box',
                            'layout'          => 'vertical',
                            'backgroundColor' => '#FFFFFF26',
                            'cornerRadius'    => '30px',
                            'width'           => '56px',
                            'height'          => '56px',
                            'justifyContent'  => 'center',
                            'alignItems'      => 'center',
                            'flex'            => 0,
                            'contents'        => [[
                                'type'  => 'text',
                                'text'  => $cfg['icon'],
                                'size'  => 'xxl',
                                'align' => 'center',
                            ]],
                        ],
                        // Title + Subtitle (เต็มความกว้าง ไม่ถูกบีบ)
                        [
                            'type'         => 'box',
                            'layout'       => 'vertical',
                            'paddingStart' => '14px',
                            'flex'         => 1,
                            'contents'     => [
                                [
                                    'type'   => 'text',
                                    'text'   => $cfg['title'],
                                    'size'   => 'xxl',
                                    'weight' => 'bold',
                                    'color'  => '#FFFFFF',
                                    'wrap'   => false,
                                ],
                                [
                                    'type'  => 'text',
                                    'text'  => $cfg['subtitle'],
                                    'size'  => 'sm',
                                    'color' => '#FFFFFFCC',
                                    'wrap'  => false,
                                ],
                            ],
                        ],
                    ],
                ],

                // ── แถวล่าง: ORDER ID badge เต็มแถว ไม่ตัด ────────────
                [
                    'type'            => 'box',
                    'layout'          => 'horizontal',
                    'backgroundColor' => '#00000033',
                    'cornerRadius'    => '8px',
                    'paddingTop'      => '8px',
                    'paddingBottom'   => '8px',
                    'paddingStart'    => '12px',
                    'paddingEnd'      => '12px',
                    'alignItems'      => 'center',
                    'contents'        => [
                        [
                            'type'  => 'text',
                            'text'  => '#',
                            'size'  => 'xs',
                            'color' => '#FFFFFF99',
                            'flex'  => 0,
                        ],
                        [
                            'type'         => 'text',
                            'text'         => $orderData['order_id'] ?? '-',
                            'size'         => 'sm',
                            'color'        => '#FFFFFF',
                            'weight'       => 'bold',
                            'flex'         => 1,
                            'paddingStart' => '6px',
                            'wrap'         => false,
                        ],
                        [
                            'type'   => 'text',
                            'text'   => 'เลขที่ใบเบิก',
                            'size'   => 'xxs',
                            'color'  => '#FFFFFF99',
                            'flex'   => 0,
                            'align'  => 'end',
                        ],
                    ],
                ],
            ],
        ];
    }

    /* ── Detail rows section */
    private function detailSection(array $cfg, array $orderData, array $items): array
    {
        $rows = [];

        // รายการพัสดุ
        if (!empty($items)) {
            $itemCount = count($items);
            $displayItems = array_slice($items, 0, 5); // แสดงสูงสุด 5 รายการ

            $rows[] = $this->iconRow('📦', 'รายการพัสดุ (' . $itemCount . ' รายการ)',
                implode("\n", array_map(fn($i) => '• ' . ($i['sup_name'] ?? ''), $displayItems))
                . ($itemCount > 5 ? "\n  + อีก " . ($itemCount - 5) . ' รายการ...' : ''),
                $cfg['bgColor'], $cfg['iconBg']);
        }

        $rows[] = ['type' => 'separator', 'margin' => 'md', 'color' => '#E5E7EB'];

        // ผู้เบิก
        $personLines = trim(($orderData['order_by_name'] ?? '-'));
        if (!empty($orderData['order_by_position'])) {
            $personLines .= "\n" . $orderData['order_by_position'];
        }
        $rows[] = $this->iconRow('👤', 'ผู้เบิกจ่าย', $personLines, $cfg['bgColor'], $cfg['iconBg']);

        // กลุ่มงาน
        $rows[] = $this->iconRow('🏢', 'กลุ่มงาน / หน่วยงาน',
            $orderData['order_from_depart'] ?? '-', $cfg['bgColor'], $cfg['iconBg']);

        // วัตถุประสงค์
        if (!empty($orderData['order_for'])) {
            $rows[] = $this->iconRow('🎯', 'วัตถุประสงค์การเบิก',
                $orderData['order_for'], $cfg['bgColor'], $cfg['iconBg']);
        }

        // วันที่เบิก
        $rows[] = $this->iconRow('📅', 'วันที่เบิก',
            $orderData['order_date_time'] ?? '-', $cfg['bgColor'], $cfg['iconBg']);

        // ผู้รับพัสดุ
        if (!empty($orderData['receive_hr_name'])) {
            $rows[] = ['type' => 'separator', 'margin' => 'md', 'color' => '#E5E7EB'];
            $rows[] = $this->iconRow('📬', 'ผู้รับพัสดุ',
                $orderData['receive_hr_name'], $cfg['bgColor'], $cfg['iconBg']);
        }

        return [
            'type'       => 'box',
            'layout'     => 'vertical',
            'paddingAll' => '16px',
            'spacing'    => 'md',
            'contents'   => $rows,
        ];
    }

    /* ── Single icon row (icon box + label/value) */
    private function iconRow(string $icon, string $label, string $value, string $accentColor, string $iconBg): array
    {
        return [
            'type'       => 'box',
            'layout'     => 'horizontal',
            'alignItems' => 'flex-start',
            'contents'   => [
                // Icon box (left)
                [
                    'type'            => 'box',
                    'layout'          => 'vertical',
                    'backgroundColor' => $iconBg,
                    'cornerRadius'    => '8px',
                    'width'           => '40px',
                    'height'          => '40px',
                    'justifyContent'  => 'center',
                    'alignItems'      => 'center',
                    'flex'            => 0,
                    'contents'        => [[
                        'type'  => 'text',
                        'text'  => $icon,
                        'size'  => 'md',
                        'align' => 'center',
                    ]],
                ],
                // Label + Value (right)
                [
                    'type'         => 'box',
                    'layout'       => 'vertical',
                    'paddingStart' => '12px',
                    'flex'         => 1,
                    'contents'     => [
                        [
                            'type'  => 'text',
                            'text'  => $label,
                            'size'  => 'xs',
                            'color' => '#9CA3AF',
                        ],
                        [
                            'type'  => 'text',
                            'text'  => $value ?: '-',
                            'size'  => 'sm',
                            'color' => '#111827',
                            'wrap'  => true,
                        ],
                    ],
                ],
            ],
        ];
    }

    /* ── Status summary box (light colored, at bottom of body) */
    private function statusSummary(array $cfg, array $orderData): array
    {
        return [
            'type'            => 'box',
            'layout'          => 'vertical',
            'backgroundColor' => $cfg['lightBg'],
            'paddingAll'      => '14px',
            'paddingTop'      => '12px',
            'paddingBottom'   => '12px',
            'contents'        => [
                [
                    'type'       => 'box',
                    'layout'     => 'horizontal',
                    'alignItems' => 'center',
                    'contents'   => [
                        ['type' => 'text', 'text' => $cfg['icon'], 'size' => 'lg', 'flex' => 0],
                        [
                            'type'         => 'box',
                            'layout'       => 'vertical',
                            'paddingStart' => '10px',
                            'flex'         => 1,
                            'contents'     => [
                                [
                                    'type'   => 'text',
                                    'text'   => 'สถานะ: ' . $cfg['statusText'],
                                    'size'   => 'sm',
                                    'weight' => 'bold',
                                    'color'  => $cfg['accentText'],
                                ],
                                [
                                    'type'   => 'text',
                                    'text'   => 'เลขที่ใบเบิก: ' . ($orderData['order_id'] ?? '-'),
                                    'size'   => 'xs',
                                    'color'  => '#6B7280',
                                    'margin' => 'xs',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /* ===================================================================
     |  BUILD BROADCAST — ประชาสัมพันธ์ข่าวสาร (โครงสร้างเดียวกับ build())
     | ================================================================= */
    public function buildBroadcast(string $icon, string $message, string $category = ''): array
    {
        $hospitalName = Setting::get('hospital_name', 'โรงพยาบาล');
        $headerImage  = trim((string) Setting::get('hospital_logo_url', self::HEADER_IMAGE));
        $dateStr      = now()->format('d/m/Y H:i') . ' น.';
        $title        = $category ?: 'ข่าวประชาสัมพันธ์';

        $bubble = [
            'type' => 'bubble',
            'size' => 'mega',

            // ── Body ──────────────────────────────────────────────────
            'body' => [
                'type'       => 'box',
                'layout'     => 'vertical',
                'paddingAll' => '0px',
                'spacing'    => 'none',
                'contents'   => [

                    // Title bar (purple) — 2-row เหมือน statusHeader()
                    [
                        'type'            => 'box',
                        'layout'          => 'vertical',
                        'backgroundColor' => '#7c3aed',
                        'paddingAll'      => '18px',
                        'spacing'         => 'md',
                        'contents'        => [
                            // แถวบน: icon + title
                            [
                                'type'       => 'box',
                                'layout'     => 'horizontal',
                                'alignItems' => 'center',
                                'contents'   => [
                                    [
                                        'type'            => 'box',
                                        'layout'          => 'vertical',
                                        'backgroundColor' => '#FFFFFF26',
                                        'cornerRadius'    => '30px',
                                        'width'           => '56px',
                                        'height'          => '56px',
                                        'justifyContent'  => 'center',
                                        'alignItems'      => 'center',
                                        'flex'            => 0,
                                        'contents'        => [[
                                            'type'  => 'text',
                                            'text'  => $icon,
                                            'size'  => 'xxl',
                                            'align' => 'center',
                                        ]],
                                    ],
                                    [
                                        'type'         => 'box',
                                        'layout'       => 'vertical',
                                        'paddingStart' => '14px',
                                        'flex'         => 1,
                                        'contents'     => [
                                            [
                                                'type'   => 'text',
                                                'text'   => $title,
                                                'size'   => 'xxl',
                                                'weight' => 'bold',
                                                'color'  => '#FFFFFF',
                                                'wrap'   => false,
                                            ],
                                            [
                                                'type'  => 'text',
                                                'text'  => 'Public Relations',
                                                'size'  => 'sm',
                                                'color' => '#FFFFFFCC',
                                                'wrap'  => false,
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            // แถวล่าง: โรงพยาบาล + วันที่
                            [
                                'type'            => 'box',
                                'layout'          => 'horizontal',
                                'backgroundColor' => '#00000033',
                                'cornerRadius'    => '8px',
                                'paddingTop'      => '8px',
                                'paddingBottom'   => '8px',
                                'paddingStart'    => '12px',
                                'paddingEnd'      => '12px',
                                'alignItems'      => 'center',
                                'contents'        => [
                                    [
                                        'type'  => 'text',
                                        'text'  => '🏥',
                                        'size'  => 'xs',
                                        'flex'  => 0,
                                    ],
                                    [
                                        'type'         => 'text',
                                        'text'         => $hospitalName,
                                        'size'         => 'sm',
                                        'color'        => '#FFFFFF',
                                        'weight'       => 'bold',
                                        'flex'         => 1,
                                        'paddingStart' => '6px',
                                        'wrap'         => false,
                                    ],
                                    [
                                        'type'   => 'text',
                                        'text'   => $dateStr,
                                        'size'   => 'xxs',
                                        'color'  => '#FFFFFF99',
                                        'flex'   => 0,
                                        'align'  => 'end',
                                    ],
                                ],
                            ],
                        ],
                    ],

                    // Message section — โครงสร้างเดียวกับ detailSection()
                    [
                        'type'       => 'box',
                        'layout'     => 'vertical',
                        'paddingAll' => '16px',
                        'spacing'    => 'md',
                        'contents'   => [
                            // Message row
                            [
                                'type'       => 'box',
                                'layout'     => 'horizontal',
                                'alignItems' => 'flex-start',
                                'contents'   => [
                                    // Icon box
                                    [
                                        'type'            => 'box',
                                        'layout'          => 'vertical',
                                        'backgroundColor' => '#ede9fe',
                                        'cornerRadius'    => '8px',
                                        'width'           => '40px',
                                        'height'          => '40px',
                                        'justifyContent'  => 'center',
                                        'alignItems'      => 'center',
                                        'flex'            => 0,
                                        'contents'        => [[
                                            'type'  => 'text',
                                            'text'  => $icon,
                                            'size'  => 'md',
                                            'align' => 'center',
                                        ]],
                                    ],
                                    // Label + message text
                                    [
                                        'type'         => 'box',
                                        'layout'       => 'vertical',
                                        'paddingStart' => '12px',
                                        'flex'         => 1,
                                        'contents'     => [
                                            [
                                                'type'  => 'text',
                                                'text'  => 'ข้อความประชาสัมพันธ์',
                                                'size'  => 'xs',
                                                'color' => '#9CA3AF',
                                            ],
                                            [
                                                'type'  => 'text',
                                                'text'  => $message,
                                                'size'  => 'sm',
                                                'color' => '#111827',
                                                'wrap'  => true,
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            ['type' => 'separator', 'margin' => 'md', 'color' => '#E5E7EB'],
                            // Date row
                            [
                                'type'       => 'box',
                                'layout'     => 'horizontal',
                                'alignItems' => 'flex-start',
                                'contents'   => [
                                    [
                                        'type'            => 'box',
                                        'layout'          => 'vertical',
                                        'backgroundColor' => '#ede9fe',
                                        'cornerRadius'    => '8px',
                                        'width'           => '40px',
                                        'height'          => '40px',
                                        'justifyContent'  => 'center',
                                        'alignItems'      => 'center',
                                        'flex'            => 0,
                                        'contents'        => [[
                                            'type'  => 'text',
                                            'text'  => '📅',
                                            'size'  => 'md',
                                            'align' => 'center',
                                        ]],
                                    ],
                                    [
                                        'type'         => 'box',
                                        'layout'       => 'vertical',
                                        'paddingStart' => '12px',
                                        'flex'         => 1,
                                        'contents'     => [
                                            [
                                                'type'  => 'text',
                                                'text'  => 'วันที่ประชาสัมพันธ์',
                                                'size'  => 'xs',
                                                'color' => '#9CA3AF',
                                            ],
                                            [
                                                'type'  => 'text',
                                                'text'  => $dateStr,
                                                'size'  => 'sm',
                                                'color' => '#111827',
                                                'wrap'  => false,
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],

                    // Summary bar (light purple) — โครงสร้างเดียวกับ statusSummary()
                    [
                        'type'            => 'box',
                        'layout'          => 'vertical',
                        'backgroundColor' => '#f5f3ff',
                        'paddingAll'      => '14px',
                        'paddingTop'      => '12px',
                        'paddingBottom'   => '12px',
                        'contents'        => [[
                            'type'       => 'box',
                            'layout'     => 'horizontal',
                            'alignItems' => 'center',
                            'contents'   => [
                                ['type' => 'text', 'text' => $icon, 'size' => 'lg', 'flex' => 0],
                                [
                                    'type'         => 'box',
                                    'layout'       => 'vertical',
                                    'paddingStart' => '10px',
                                    'flex'         => 1,
                                    'contents'     => [
                                        [
                                            'type'   => 'text',
                                            'text'   => 'ประชาสัมพันธ์: ' . $title,
                                            'size'   => 'sm',
                                            'weight' => 'bold',
                                            'color'  => '#6d28d9',
                                        ],
                                        [
                                            'type'   => 'text',
                                            'text'   => $hospitalName,
                                            'size'   => 'xs',
                                            'color'  => '#6B7280',
                                            'margin' => 'xs',
                                        ],
                                    ],
                                ],
                            ],
                        ]],
                    ],
                ],
            ],

            // ── Footer ─────────────────────────────────────────────────
            'footer' => [
                'type'            => 'box',
                'layout'          => 'vertical',
                'paddingAll'      => '10px',
                'backgroundColor' => '#7c3aed',
                'contents'        => [[
                    'type'   => 'text',
                    'text'   => 'Asset Notify  •  ' . $hospitalName,
                    'size'   => 'xs',
                    'color'  => '#FFFFFF',
                    'align'  => 'center',
                    'weight' => 'bold',
                ]],
            ],
        ];

        // ── Header image (defensive): แสดงเฉพาะถ้า URL valid (HTTPS + PNG/JPG)
        if ($this->isValidImageUrl($headerImage)) {
            $bubble = array_merge([
                'type'   => 'bubble',
                'size'   => 'mega',
                'header' => [
                    'type'       => 'box',
                    'layout'     => 'vertical',
                    'paddingAll' => '0px',
                    'contents'   => [[
                        'type'        => 'image',
                        'url'         => $headerImage,
                        'size'        => 'full',
                        'aspectRatio' => '3:1',          // ← แก้จาก 3120:885 (เกิน 3:1 limit)
                        'aspectMode'  => 'cover',
                    ]],
                ],
            ], $bubble);
        }

        return $bubble;
    }

    /* ===================================================================
     |  Helper text messages
     | ================================================================= */
    public function getAltText(string $status, string $orderId, ?string $resendAt = null): string
    {
        $cfg  = self::STATUS[$status] ?? self::STATUS['ORDER'];
        $hosp = Setting::get('hospital_name', 'โรงพยาบาล');
        $base = $cfg['icon'] . ' ' . $cfg['label'] . " [{$orderId}] — {$hosp}";
        return $resendAt ? '[ส่งซ้ำ ' . $resendAt . '] ' . $base : $base;
    }

    public function getTextMessage(string $status, string $orderId, string $department): string
    {
        $cfg  = self::STATUS[$status] ?? self::STATUS['ORDER'];
        $hosp = Setting::get('hospital_name', 'โรงพยาบาล');
        return "{$cfg['icon']} {$cfg['label']}\nเลขที่: {$orderId}\nกลุ่มงาน: {$department}\n{$hosp}";
    }

    /**
     * ─── Rich Text Notification ─────────────────────────────────────
     * สร้างข้อความ text ที่มีรายละเอียดครบเหมือน Flex Card
     * ใช้ Unicode box-drawing + emoji + indent เพื่อให้อ่านสวยใน LINE
     *
     * เนื่องจาก MOPHAlert backend (LINE Notify) ไม่รองรับ Flex Message
     * — ระบบจึงใช้ Rich Text เป็นรูปแบบหลักในการแจ้งเตือน
     *
     * Max LINE message length: 5,000 ตัวอักษร — รูปแบบนี้อยู่ประมาณ 400-800
     */
    public function getRichText(string $status, array $orderData, array $items, ?string $resendAt = null): string
    {
        $cfg  = self::STATUS[$status] ?? self::STATUS['ORDER'];
        $hosp = Setting::get('hospital_name', 'โรงพยาบาล');
        $sep  = "━━━━━━━━━━━━━━━━━━━━";

        $lines = [];

        // ── Header ──
        if ($resendAt !== null) {
            $lines[] = "🔄 ส่งซ้ำ {$resendAt}";
            $lines[] = $sep;
        }
        $lines[] = "{$cfg['icon']} {$cfg['label']}";
        $lines[] = $sep;

        // ── Order ID ──
        $lines[] = "📋 เลขที่ใบเบิก";
        $lines[] = "   " . ($orderData['order_id'] ?? '-');
        $lines[] = "";

        // ── รายการพัสดุ ──
        if (!empty($items)) {
            $itemCount   = count($items);
            $displayCnt  = min(5, $itemCount);
            $lines[] = "📦 รายการพัสดุ ({$itemCount} รายการ)";
            foreach (array_slice($items, 0, 5) as $item) {
                $name = trim($item['sup_name'] ?? '');
                $unit = trim($item['unit_name'] ?? '');
                $lines[] = "   • " . $name . ($unit ? " ({$unit})" : '');
            }
            if ($itemCount > 5) {
                $remaining = $itemCount - 5;
                $lines[] = "   + อีก {$remaining} รายการ...";
            }
            $lines[] = "";
        }

        // ── ผู้เบิก ──
        $byName = trim($orderData['order_by_name'] ?? '');
        if ($byName !== '') {
            $lines[] = "👤 ผู้เบิกจ่าย";
            $lines[] = "   " . $byName;
            if (!empty($orderData['order_by_position'])) {
                $lines[] = "   " . $orderData['order_by_position'];
            }
            $lines[] = "";
        }

        // ── กลุ่มงาน ──
        $depart = trim($orderData['order_from_depart'] ?? '');
        if ($depart !== '') {
            $lines[] = "🏢 กลุ่มงาน / หน่วยงาน";
            $lines[] = "   " . $depart;
            $lines[] = "";
        }

        // ── วัตถุประสงค์ ──
        $reason = trim($orderData['order_for'] ?? '');
        if ($reason !== '') {
            $lines[] = "🎯 วัตถุประสงค์";
            $lines[] = "   " . $reason;
            $lines[] = "";
        }

        // ── วันที่ ──
        $date = trim($orderData['order_date_time'] ?? '');
        if ($date !== '') {
            $lines[] = "📅 วันที่เบิก";
            $lines[] = "   " . $date;
            $lines[] = "";
        }

        // ── ผู้รับพัสดุ ──
        $receiver = trim($orderData['receive_hr_name'] ?? '');
        if ($receiver !== '') {
            $lines[] = "📬 ผู้รับพัสดุ";
            $lines[] = "   " . $receiver;
            $lines[] = "";
        }

        // ── Status summary + Footer ──
        $lines[] = $sep;
        $lines[] = "สถานะ: {$cfg['statusText']}";
        $lines[] = "🏥 " . $hosp;

        return implode("\n", $lines);
    }
}
