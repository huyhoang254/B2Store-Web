// ==================== COMMENT HANDLING ====================
async function submitComment(event, scriptId) {
    event.preventDefault();

    const form = event.target;
    const input = form.querySelector('input[type="text"]');
    const comment = input.value.trim();

    if (!comment) return;

    const submitBtn = form.querySelector('button[type="submit"]');
    const originalHTML = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    try {
        const response = await fetch('api/comment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                script_id: scriptId,
                comment: comment
            })
        });

        const result = await response.json();

        if (result.success) {
            // Reload page to show new comment
            window.location.reload();
        } else {
            alert(result.error || 'Failed to post comment');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHTML;
        }
    } catch (error) {
        console.error('Error posting comment:', error);
        alert('Failed to post comment');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalHTML;
    }
}

// ==================== SAVE HANDLING ====================
async function toggleSave(scriptId) {
    const btn = event.target.closest('.btn-save');
    if (!btn) return;

    try {
        const response = await fetch('api/save.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                script_id: scriptId
            })
        });

        const result = await response.json();

        if (result.success) {
            const icon = btn.querySelector('i');
            if (result.saved) {
                icon.classList.remove('far');
                icon.classList.add('fas');
                btn.style.background = 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)';
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                btn.style.background = '';
            }
        }
    } catch (error) {
        console.error('Error toggling save:', error);
    }
}

// ==================== REACTION HANDLING ====================
async function toggleReaction(scriptId, emoji) {
    try {
        const response = await fetch('api/reaction.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                script_id: scriptId,
                emoji: emoji
            })
        });

        const result = await response.json();

        if (result.success) {
            // Simply reload the page to show updated reactions
            window.location.reload();
        }
    } catch (error) {
        console.error('Error toggling reaction:', error);
    }
}

// ==================== DOWNLOAD HANDLING ====================
async function downloadScript(scriptId, isVipScript = false) {
    const btn = event?.target?.closest('.btn-download-main') || event?.target?.closest('.btn-download');
    if (!btn) return;

    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing Download...';
    btn.disabled = true;

    try {
        const response = await fetch(`api/download.php?id=${scriptId}`);
        const result = await response.json();

        if (result.success && result.download_url) {
            // Create temporary link and trigger download
            const link = document.createElement('a');
            link.href = result.download_url;
            link.download = result.filename || 'download';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            btn.innerHTML = '<i class="fas fa-check-circle"></i> Downloaded Successfully!';
            btn.style.background = '#16c784';

            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.style.background = '';
                btn.disabled = false;
            }, 2000);
        } else {
            throw new Error(result.error || 'Download failed');
        }
    } catch (error) {
        console.error('Error downloading:', error);
        btn.innerHTML = '<i class="fas fa-exclamation-circle"></i> Download Failed';
        btn.style.background = '#ea3943';

        setTimeout(() => {
            btn.innerHTML = originalHTML;
            btn.style.background = '';
            btn.disabled = false;
        }, 2000);
    }
}

// VIP IP Locking Logic Removed


// ==================== REPORT MODAL ====================
function openReportModal() {
    document.getElementById('reportModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeReportModal() {
    document.getElementById('reportModal').style.display = 'none';
    document.body.style.overflow = '';
    // Reset form
    const radios = document.querySelectorAll('input[name="report_reason"]');
    radios.forEach(radio => radio.checked = false);
    document.getElementById('reportDetails').value = '';
}

// Close modal when clicking outside
window.onclick = function (event) {
    const modal = document.getElementById('reportModal');
    if (event.target === modal) {
        closeReportModal();
    }
}

async function submitReport() {
    const scriptId = new URLSearchParams(window.location.search).get('id');
    const reason = document.querySelector('input[name="report_reason"]:checked')?.value;
    const details = document.getElementById('reportDetails').value;

    if (!reason) {
        alert('Please select a reason for reporting');
        return;
    }

    const submitBtn = document.querySelector('.btn-submit-report');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';

    try {
        const response = await fetch('api/report.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                script_id: parseInt(scriptId),
                reason: reason,
                details: details
            })
        });

        const result = await response.json();

        if (result.success) {
            alert('Report submitted successfully!');
            closeReportModal();
        } else {
            alert(result.message || 'Failed to submit report');
        }
    } catch (error) {
        console.error('Error submitting report:', error);
        alert('Failed to submit report');
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
}
