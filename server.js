import express from 'express';
const app = express();
const PORT = 3000;

// API check QR status
app.get('/api/check-status', (req, res) => {
    const code = req.query.code;

    if (!code) {
        return res.status(400).json({ error: 'Thiếu tham số mã QR' });
    }

    const parts = code.split('*');

    if (parts.length !== 7) {
        return res.status(400).json({ error: 'Mã QR không đúng định dạng' });
    }

    const [location, lab, device, deviceType, booking_id, start_ts, end_ts] = parts;

    // Convert UNIX timestamp to ISO time
    const start_time = new Date(parseInt(start_ts) * 1000).toISOString();
    const end_time = new Date(parseInt(end_ts) * 1000).toISOString();

    res.json({
        status: 'Enable',
        booking_id,
        start_time,
        end_time
    });
});

app.listen(PORT, () => {
    console.log(`✅ API chạy tại http://localhost:${PORT}`);
});
