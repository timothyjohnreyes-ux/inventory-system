@php
    $isOutOfStock = $status === 'out_of_stock';
    $statusLabel = $isOutOfStock ? 'Out of stock' : 'Low stock';
    $accent = $isOutOfStock ? '#b42318' : '#b54708';
    $accentLight = $isOutOfStock ? '#fef3f2' : '#fffaeb';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $statusLabel }} stock alert</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f6fb; color:#172b4d; font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f6fb; padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; background-color:#ffffff; border:1px solid #e4eaf2; border-radius:14px; overflow:hidden;">
                    <tr>
                        <td style="padding:22px 28px; background-color:#075985; color:#ffffff;">
                            <p style="margin:0; font-size:12px; line-height:18px; letter-spacing:1.2px; text-transform:uppercase; color:#dbeafe;">{{ config('app.name') }}</p>
                            <p style="margin:5px 0 0; font-size:20px; line-height:26px; font-weight:700;">Inventory alert</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <span style="display:inline-block; padding:6px 10px; border-radius:999px; background-color:{{ $accentLight }}; color:{{ $accent }}; font-size:12px; line-height:16px; font-weight:700;">{{ $statusLabel }}</span>
                            <h1 style="margin:16px 0 8px; color:#102a43; font-size:24px; line-height:32px;">Stock level needs attention</h1>
                            <p style="margin:0 0 22px; color:#526579; font-size:15px; line-height:23px;">A supply has reached an alert level. Review the details below and plan the next inventory action.</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e4eaf2; border-radius:10px;">
                                <tr>
                                    <td style="padding:15px 16px; border-bottom:1px solid #e4eaf2; color:#62758a; font-size:13px;">Product</td>
                                    <td align="right" style="padding:15px 16px; border-bottom:1px solid #e4eaf2; color:#102a43; font-size:14px; font-weight:700;">{{ $productName }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:15px 16px; border-bottom:1px solid #e4eaf2; color:#62758a; font-size:13px;">SKU</td>
                                    <td align="right" style="padding:15px 16px; border-bottom:1px solid #e4eaf2; color:#102a43; font-size:14px;">{{ $sku }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:15px 16px; border-bottom:1px solid #e4eaf2; color:#62758a; font-size:13px;">Current quantity</td>
                                    <td align="right" style="padding:15px 16px; border-bottom:1px solid #e4eaf2; color:{{ $accent }}; font-size:18px; font-weight:700;">{{ number_format($quantity) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:15px 16px; color:#62758a; font-size:13px;">Reorder level</td>
                                    <td align="right" style="padding:15px 16px; color:#102a43; font-size:14px; font-weight:700;">{{ number_format($reorderLevel) }}</td>
                                </tr>
                            </table>

                            <p style="margin:22px 0 0; color:#526579; font-size:14px; line-height:22px;">Please review this item in the inventory system.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px; border-top:1px solid #e4eaf2; background-color:#f8fafc; color:#718096; font-size:12px; line-height:18px;">This is an automatic notification from {{ config('app.name') }}.</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
