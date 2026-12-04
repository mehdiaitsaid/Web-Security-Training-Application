const express = require('express');
const cors = require('cors');
const fs = require('fs');

const app = express();

app.use(cors());
app.use(express.json());

app.post('/collect', (req, res) => {
    const record = {
        demo: req.body.demo,
        timestamp: new Date().toISOString()
    };

    console.log(record);

    const data = JSON.parse(
        fs.readFileSync('db.json', 'utf8')
    );

    data.logs.push(record);

    fs.writeFileSync(
        'db.json',
        JSON.stringify(data, null, 2)
    );

    res.json({ success: true });
});

app.listen(3000, '127.0.0.1', () => {
    console.log('Server: http://127.0.0.1:3000');
});