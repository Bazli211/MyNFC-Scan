const stickerForm = document.getElementById('nfc-sticker-form');
const stickerInput = document.getElementById('sticker_id');
const writeButton = document.getElementById('writeNFC');
const checkButton = stickerForm.querySelector('[type="submit"]');
const statusMessage = document.getElementById('status');
let verifiedSticker = null;

function showStatus(message, kind = 'info') {
    statusMessage.textContent = message;
    statusMessage.className = 'mt-4 alert alert-' + kind;
    statusMessage.hidden = false;
}

stickerInput.addEventListener('input', () => {
    verifiedSticker = null;
    writeButton.disabled = true;
    statusMessage.hidden = true;
});

stickerForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    const stickerId = stickerInput.value.trim();
    const csrfToken = stickerForm.elements.namedItem('_token').value;
    verifiedSticker = null;
    writeButton.disabled = true;
    checkButton.disabled = true;

    try {
        const response = await fetch(stickerForm.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ sticker_id: stickerId }),
        });
        const result = await response.json();

        if (stickerInput.value.trim() !== stickerId) {
            return;
        }

        if (!response.ok) {
            showStatus(result.message || 'Could not check the sticker.', 'danger');
            return;
        }

        verifiedSticker = result.sticker_id;
        writeButton.disabled = false;
        showStatus('Sticker approved. Select Write to NFC and hold your phone near the tag.', 'success');
    } catch {
        showStatus('Could not check the sticker. Try again.', 'danger');
    } finally {
        checkButton.disabled = false;
    }
});

writeButton.addEventListener('click', async () => {
    if (!verifiedSticker) {
        return;
    }

    if (!('NDEFReader' in window)) {
        showStatus('Web NFC requires a compatible browser and a secure connection.', 'danger');
        return;
    }

    writeButton.disabled = true;
    checkButton.disabled = true;
    stickerInput.disabled = true;

    try {
        const writer = new NDEFReader();
        await writer.write({ records: [{ recordType: 'text', data: verifiedSticker }] });
        showStatus('NFC sticker written successfully.', 'success');
    } catch {
        showStatus('Could not write the NFC sticker. Check browser permissions and try a writable tag.', 'danger');
    } finally {
        checkButton.disabled = false;
        stickerInput.disabled = false;
        writeButton.disabled = !verifiedSticker;
    }
});
