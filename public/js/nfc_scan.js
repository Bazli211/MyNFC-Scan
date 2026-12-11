const scanButton = document.getElementById('scan-button');
const fineButton = document.getElementById('fine-button');
const cancelButton = document.getElementById('cancel-button');
const result = document.getElementById('result');
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
let currentScan;

function stopScan() {
    currentScan?.abort();
    currentScan = undefined;
}

function readIdentifiers(records) {
    const record = records.find((entry) => entry.recordType === 'text' && entry.data)
        || records.find((entry) => entry.data);
    const text = record && new TextDecoder(record.encoding || 'utf-8').decode(record.data);
    const parts = text?.split(',').map((part) => part.trim());

    if (!parts || parts.length > 2 || parts.some((part) => !part)) {
        return null;
    }

    return parts.length === 2
        ? { student_matricNum: parts[0], sticker_id: parts[1] }
        : { sticker_id: parts[0] };
}

async function checkTag(event) {
    stopScan();
    scanButton.disabled = true;

    try {
        const identifiers = readIdentifiers(event.message.records);
        if (!identifiers) {
            result.textContent = 'This tag does not contain a sticker ID.';
            return;
        }

        const response = await fetch(scanButton.dataset.url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(identifiers),
        });
        const details = await response.json();

        if (!response.ok || !details.success) {
            result.textContent = details.message || 'Could not verify the sticker.';
            return;
        }

        result.textContent = details.message || 'Approved sticker verified.';
        if (details.fine_required) {
            const fineUrl = new URL(fineButton.dataset.url, window.location.origin);
            fineUrl.searchParams.set('sticker_id', details.data.sticker_id);
            fineButton.dataset.destination = fineUrl.href;
            fineButton.disabled = false;
        }
    } catch {
        result.textContent = 'Could not read or verify the sticker. Try scanning again.';
    } finally {
        scanButton.disabled = false;
    }
}

scanButton.addEventListener('click', async () => {
    stopScan();
    fineButton.disabled = true;
    delete fineButton.dataset.destination;

    if (!('NDEFReader' in window)) {
        result.textContent = 'Web NFC requires a compatible browser and a secure connection.';
        return;
    }

    const scan = new AbortController();
    currentScan = scan;
    const reader = new NDEFReader();
    reader.addEventListener('reading', checkTag, { signal: scan.signal });
    reader.addEventListener('readingerror', () => {
        result.textContent = 'Could not read that NFC tag. Try moving your phone closer.';
    }, { signal: scan.signal });

    try {
        result.textContent = 'Hold your phone near the NFC sticker.';
        await reader.scan({ signal: scan.signal });
    } catch {
        if (currentScan === scan) {
            stopScan();
            result.textContent = 'Could not start NFC scanning. Check browser permissions.';
        }
    }
});

fineButton.addEventListener('click', () => {
    if (fineButton.dataset.destination) {
        window.location.assign(fineButton.dataset.destination);
    }
});

cancelButton.addEventListener('click', () => {
    window.location.assign(cancelButton.dataset.url);
});
