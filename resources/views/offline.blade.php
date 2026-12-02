<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Đang Ngoại Tuyến | {{ config('moneyapp.brand_name', 'Money App') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #F8FAFC; color: #0F172A; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 420px; width: 100%; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 28px; text-align: center; }
        h1 { font-size: 20px; margin: 0 0 8px; }
        p { font-size: 14px; color: #64748B; line-height: 1.6; margin: 0 0 20px; }
        button { background: #2563EB; color: #FFFFFF; border: 0; border-radius: 8px; padding: 10px 18px; font-size: 14px; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Không có kết nối mạng</h1>
        <p>Để đảm bảo tính chính xác tuyệt đối của số liệu tài chính, {{ config('moneyapp.brand_name', 'Money App') }} yêu cầu kết nối mạng để đồng bộ với sổ cái.</p>
        <button type="button" onclick="window.location.reload()">Thử kết nối lại</button>
    </div>
</body>
</html>
