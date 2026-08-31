// Script details modal functionality

let currentModalScriptId = null;

// Replace openScript from dashboard.js
window.openScript = function(scriptId) {
    // Show modal and loading state
    const modal = document.getElementById('scriptDetailsModal');
    if (!modal) {
        alert("CRITICAL ERROR: scriptDetailsModal element not found in HTML!");
        return;
    }
    
    currentModalScriptId = scriptId;
    // Clear any in-progress closing animation before showing again
    modal.classList.remove('closing');
    modal.style.display = 'flex';
    modal.style.pointerEvents = 'auto';
    modal.style.zIndex = '9999999';
    // Force reflow so the transition fires from the initial (hidden) state
    void modal.offsetWidth;
    modal.classList.add('active');
    
    // Show modern loading overlay instantly
    const overlay = document.getElementById('smLoadingOverlay');
    if (overlay) {
        overlay.style.transition = 'none';
        overlay.style.opacity = '1';
        overlay.style.visibility = 'visible';
        // restore transition immediately after layout logic
        setTimeout(() => overlay.style.transition = 'opacity 0.4s ease, visibility 0.4s', 20);
    }
    
    // Stop previous video if playing and clear old data so it's not briefly visible
    document.getElementById('smMediaContainer').innerHTML = '';
    
    // Fetch data
    fetch(`api/get-script-details.php?id=${scriptId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                populateModal(data);
            } else {
                if (data.requires_vip) {
                    closeScriptModal();
                    if(typeof showVipModal === 'function') showVipModal();
                } else if (data.requires_booster) {
                    closeScriptModal();
                    if(typeof showBoosterModal === 'function') showBoosterModal();
                } else if (data.redirect) {
                    window.location.href = data.redirect;
                } else {
                    alert('Error: ' + data.error);
                    closeScriptModal();
                }
            }
        })
        .catch(err => {
            console.error(err);
            alert('Failed to load script details.');
            closeScriptModal();
        });
}

// Flush any early clicks that happened before this script loaded
if (window._scriptQueue && window._scriptQueue.open) {
    window._scriptQueue.open.forEach(id => window.openScript(id));
    window._scriptQueue.open = [];
}
if (window._scriptQueue && window._scriptQueue.vip && typeof showVipModal === 'function') {
    window._scriptQueue.vip.forEach(() => showVipModal());
    window._scriptQueue.vip = [];
}
if (window._scriptQueue && window._scriptQueue.booster && typeof showBoosterModal === 'function') {
    window._scriptQueue.booster.forEach(() => showBoosterModal());
    window._scriptQueue.booster = [];
};

function closeScriptModal() {
    const modal = document.getElementById('scriptDetailsModal');
    if (!modal) return;

    // Already in the middle of closing — don't double-fire
    if (modal.classList.contains('closing')) return;

    // Swap active → closing to trigger scale-down + fade-out CSS transition
    modal.classList.remove('active');
    modal.classList.add('closing');

    // Wait for the CSS transition to finish (matches 0.35s in script-modal.css)
    setTimeout(() => {
        modal.classList.remove('closing');
        modal.style.display = 'none';
        modal.style.pointerEvents = 'none';

        // Stop any playing video
        document.getElementById('smMediaContainer').innerHTML = '';

        // Reset loading overlay for next time
        const overlay = document.getElementById('smLoadingOverlay');
        if (overlay) {
            overlay.style.transition = 'none';
            overlay.style.opacity = '1';
            overlay.style.visibility = 'visible';
        }
    }, 370); // slightly over 350ms to ensure transition is complete
}

function loadYouTubePlayer(wrapper, videoId) {
    const iframe = document.createElement('iframe');
    iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0`;
    iframe.frameBorder = '0';
    iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
    iframe.allowFullscreen = true;
    iframe.style.width = '100%';
    iframe.style.height = '100%';
    iframe.style.position = 'absolute';
    iframe.style.top = '0';
    iframe.style.left = '0';
    // Replace the wrapper with the iframe
    wrapper.parentNode.replaceChild(iframe, wrapper);
}

// Close modal when clicking outside content
document.getElementById('scriptDetailsModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeScriptModal();
    }
});

function populateModal(data) {
    const script = data.script;
    const comments = data.comments;
    const reactions = data.reactions;
    
    // Setup Media
    const mediaContainer = document.getElementById('smMediaContainer');
    let mediaHtml = '';
    if (script.youtube_id) {
        const ytThumb = `https://img.youtube.com/vi/${script.youtube_id}/maxresdefault.jpg`;
        mediaHtml = `
            <div class="yt-preview-wrapper" onclick="loadYouTubePlayer(this, '${script.youtube_id}')">
                <img src="${ytThumb}" alt="${script.title}" class="yt-thumb"
                     onerror="this.src='https://img.youtube.com/vi/${script.youtube_id}/hqdefault.jpg'">
                <div class="yt-play-btn">
                    <svg height="100%" version="1.1" viewBox="0 0 68 48" width="100%">
                        <path class="yt-play-btn-bg" d="M66.52,7.74c-0.78-2.93-2.49-5.41-5.42-6.19C55.79,.13,34,0,34,0S12.21,.13,6.9,1.55 C3.97,2.33,2.27,4.81,1.48,7.74C0.06,13.05,0,24,0,24s0.06,10.95,1.48,16.26c0.78,2.93,2.49,5.41,5.42,6.19 C12.21,47.87,34,48,34,48s21.79-0.13,27.1-1.55c2.93-0.78,4.64-3.26,5.42-6.19C67.94,34.95,68,24,68,24S67.94,13.05,66.52,7.74z" fill="#ff0000"></path>
                        <path d="M 45,24 27,14 27,34" fill="#fff"></path>
                    </svg>
                </div>
            </div>
        `;
    } else {
        mediaHtml = `<img src="${script.thumbnail_url || 'https://via.placeholder.com/800x450/1a1a2e/ffffff?text=No+Preview'}" alt="${script.title}">`;
    }
    
    // Media Overlay Buttons (e.g. YouTube watch)
    mediaHtml += `<div class="media-overlay-controls">
        <div class="action-icon-btns"></div>
    `;
    if (script.youtube_id) {
        mediaHtml += `<a href="${script.youtube_url}" target="_blank" class="watch-on-youtube">
            Watch on <i class="fab fa-youtube"></i> YouTube
        </a>`;
    }
    mediaHtml += `</div>`;
    mediaContainer.innerHTML = mediaHtml;
    
    // Header setup
    document.getElementById('smTitle').innerText = script.title;
    document.getElementById('smDescription').innerHTML = script.description.replace(/\n/g, '<br>');
    
    let badgesHtml = '';
    const scriptPrice = parseFloat(script.price) || 0;
    const isPurchased = !!script.is_purchased;
    const isStaff = !!data.isStaffUser;

    // Price Badge
    if (scriptPrice > 0) {
        badgesHtml += `<span class="sm-badge" style="background: linear-gradient(135deg, #ffffff, #e0e0e0); color: #000; font-weight: 700; border: none;"><i class="fas fa-tag"></i> ${script.formatted_price}</span>`;
    } else {
        badgesHtml += `<span class="sm-badge" style="background: rgba(16,185,129,0.2); color: #10b981; border-color: rgba(16,185,129,0.4);"><i class="fas fa-check-circle"></i> Miễn phí</span>`;
    }

    if (script.category_is_vip) badgesHtml += `<span class="sm-badge" style="background: rgba(255,193,7,0.15); color: #ffc107; border-color: rgba(255,193,7,0.3);"><i class="fas fa-crown"></i> VIP</span>`;
    if (script.category_is_booster) badgesHtml += `<span class="sm-badge" style="background: rgba(233,30,99,0.15); color: #e91e63; border-color: rgba(233,30,99,0.3);"><i class="fas fa-rocket"></i> BOOSTER</span>`;
    badgesHtml += `<span class="sm-badge">${script.category_name}</span>`;
    document.getElementById('smBadges').innerHTML = badgesHtml;
    
    document.getElementById('smUploaderAvatar').src = script.avatar_url;
    document.getElementById('smUploaderName').innerText = script.username;
    document.getElementById('smUploadedDate').innerText = script.time_ago;
    
    document.getElementById('smStats').innerHTML = `
        <span><i class="far fa-eye"></i> ${script.views_formatted}</span>
    `;
    
    // Update dashboard card UI to match new view count
    const card = document.querySelector(`[data-script-id="${script.id}"]`);
    if (card) {
        const viewSpan = card.querySelector('.card-views');
        if (viewSpan) {
            viewSpan.innerHTML = `<i class="far fa-eye"></i>\n                        ${script.views_formatted}`;
        }
    }
    
    // Actions - replace download button with Cart/BuyNow if paid and unpurchased
    const primaryAction = document.getElementById('smPrimaryAction');
    if (primaryAction) {
        if (scriptPrice > 0 && !isPurchased) {
            primaryAction.innerHTML = `
                <div style="display:flex; gap:10px; width:100%;">
                    <button type="button" class="sm-btn-download" onclick="closeScriptModal(); addToCart(${script.id}, event)"
                        style="flex:1; background:rgba(255,255,255,0.15); border:1px solid #ffffff; color:#ffffff; font-size:15px; font-weight:600; cursor:pointer;">
                        <i class="fas fa-cart-plus"></i> Thêm vào giỏ
                    </button>
                    <button type="button" class="sm-btn-download" onclick="closeScriptModal(); buyNow(${script.id}, event)"
                        style="flex:1.2; background:linear-gradient(135deg, #ffffff, #e0e0e0); color:#000; font-size:15px; font-weight:700; border:none; box-shadow:0 4px 15px rgba(255,255,255,0.3); cursor:pointer;">
                        <i class="fas fa-bolt"></i> Mua ngay (${script.formatted_price})
                    </button>
                </div>
            `;
        } else {
            const btnText = isPurchased ? 'ĐÃ SỞ HỮU &bull; TẢI VỀ' : 'DOWNLOAD RESOURCE';
            const btnBg = isPurchased ? 'background:rgba(16,185,129,0.2); border:1px solid #10b981; color:#10b981;' : '';
            const iconClass = isPurchased ? 'fa-check-circle' : 'fa-download';
            const sizeSpan = script.file_size_formatted ? `<span style="font-size:12px;opacity:0.7;margin-left:auto;">${script.file_size_formatted}</span>` : '';

            primaryAction.innerHTML = `
                <button class="sm-btn-download" id="smBtnDownload" onclick="downloadScript(${script.id}, ${data.isVip ? 'true' : 'false'})" style="${btnBg}; cursor:pointer;">
                    <i class="fas ${iconClass}"></i> ${btnText} ${sizeSpan}
                </button>
            `;
        }
    }
    
    const btnSaveInner = document.getElementById('smBtnSave');
    btnSaveInner.className = `sm-btn-secondary ${script.is_saved ? 'active' : ''}`;
    btnSaveInner.onclick = () => toggleModalSave(script.id);
    
    const btnReport = document.getElementById('smBtnReport');
    btnReport.onclick = () => { closeScriptModal(); openReportModal(script.id); };
    
    // Reactions
    const defaultReactions = ['🔥', '❤️', '👍', '😍', '🎉', '😂', '😮', '😢', '😡', '👎'];
    const reactionCounts = {};
    reactions.forEach(r => { reactionCounts[r.emoji] = r.count; });
    
    let reactionsHtml = '';
    defaultReactions.forEach(emoji => {
        const count = reactionCounts[emoji] || 0;
        reactionsHtml += `
            <button class="sm-reaction" onclick="toggleModalReaction(${script.id}, '${emoji}')">
                <span class="emoji">${emoji}</span>
                ${count > 0 ? `<span class="count">${count}</span>` : ''}
            </button>
        `;
    });
    document.getElementById('smReactionsList').innerHTML = reactionsHtml;
    
    // Comments
    document.getElementById('smCommentsCount').innerText = comments.length;
    let commentsHtml = '';
    if (comments.length === 0) {
        commentsHtml = `<div style="color:rgba(255,255,255,0.3); font-size:13px; text-align:center; padding:10px;">No comments yet.</div>`;
    } else {
        comments.forEach(c => {
            commentsHtml += `
                <div class="sm-comment">
                    <img src="${c.avatar_url}" class="sm-comment-avatar">
                    <div class="sm-comment-body">
                        <div class="sm-comment-header">
                            <span class="sm-comment-name">${c.username}</span>
                            <span class="sm-comment-time">${c.time_ago}</span>
                        </div>
                        <div class="sm-comment-text">${c.comment}</div>
                    </div>
                </div>
            `;
        });
    }
    document.getElementById('smCommentsList').innerHTML = commentsHtml;
    
    // Fade out loading overlay smoothly after a tiny delay
    const overlay = document.getElementById('smLoadingOverlay');
    if (overlay) {
        setTimeout(() => {
            overlay.style.opacity = '0';
            overlay.style.visibility = 'hidden';
        }, 150);
    }
}

// Modal localized functions to avoid refreshing the page immediately
async function toggleModalSave(scriptId) {
    try {
        const response = await fetch('api/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ script_id: scriptId })
        });
        const result = await response.json();
        if (result.success) {
            const btn = document.getElementById('smBtnSave');
            btn.classList.toggle('active');
            // Refresh outer toggle if needed (from dashboard.js)
            const card = document.querySelector(`[data-script-id="${scriptId}"]`);
            if (card) {
                const globalSave = card.querySelector('.save-btn');
                if (globalSave) globalSave.classList.toggle('active');
            }
            const savedPanel = document.getElementById('savedPanel');
            if (savedPanel && savedPanel.classList.contains('active')) {
                // If saved panel is open and they toggle, maybe refresh but it disrupts modal.
            }
        }
    } catch (e) {
        console.error(e);
    }
}

async function toggleModalReaction(scriptId, emoji) {
    try {
        const response = await fetch('api/reaction.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ script_id: scriptId, emoji: emoji })
        });
        const result = await response.json();
        if (result.success) {
            // Re-fetch script details to update reactions without dismissing modal
            fetchScriptDataOnlyAndUpdateReactions(scriptId);
        } else {
            alert(result.error || 'Failed to react');
        }
    } catch (e) {
        console.error(e);
    }
}

async function submitModalComment(e) {
    e.preventDefault();
    const scriptId = currentModalScriptId;
    if (!scriptId) return;
    
    const input = document.getElementById('smCommentInput');
    const text = input.value.trim();
    if (!text) return;
    
    const submitBtn = e.target.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('api/comment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ script_id: scriptId, comment: text })
        });
        const result = await response.json();
        if (result.success) {
            input.value = '';
            // Re-fetch only data to refresh comments
            fetchScriptDataOnlyAndUpdateComments(scriptId);
        } else {
            alert(result.error || 'Failed to post comment');
        }
    } catch (err) {
        console.error(err);
    } finally {
        submitBtn.disabled = false;
    }
}

function fetchScriptDataOnlyAndUpdateReactions(scriptId) {
    fetch(`api/get-script-details.php?id=${scriptId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const reactions = data.reactions;
                const defaultReactions = ['🔥', '❤️', '👍', '😍', '🎉', '😂', '😮', '😢', '😡', '👎'];
                const reactionCounts = {};
                reactions.forEach(r => { reactionCounts[r.emoji] = r.count; });
                
                let reactionsHtml = '';
                defaultReactions.forEach(emoji => {
                    const count = reactionCounts[emoji] || 0;
                    reactionsHtml += `
                        <button class="sm-reaction" onclick="toggleModalReaction(${scriptId}, '${emoji}')">
                            <span class="emoji">${emoji}</span>
                            ${count > 0 ? `<span class="count">${count}</span>` : ''}
                        </button>
                    `;
                });
                document.getElementById('smReactionsList').innerHTML = reactionsHtml;
            }
        });
}

function fetchScriptDataOnlyAndUpdateComments(scriptId) {
    fetch(`api/get-script-details.php?id=${scriptId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const comments = data.comments;
                document.getElementById('smCommentsCount').innerText = comments.length;
                let commentsHtml = '';
                if (comments.length === 0) {
                    commentsHtml = `<div style="color:rgba(255,255,255,0.3); font-size:13px; text-align:center; padding:10px;">No comments yet.</div>`;
                } else {
                    comments.forEach(c => {
                        commentsHtml += `
                            <div class="sm-comment">
                                <img src="${c.avatar_url}" class="sm-comment-avatar">
                                <div class="sm-comment-body">
                                    <div class="sm-comment-header">
                                        <span class="sm-comment-name">${c.username}</span>
                                        <span class="sm-comment-time">${c.time_ago}</span>
                                    </div>
                                    <div class="sm-comment-text">${c.comment}</div>
                                </div>
                            </div>
                        `;
                    });
                }
                document.getElementById('smCommentsList').innerHTML = commentsHtml;
            }
        });
}

// ==================== REPORT MODAL ====================
function openReportModal(scriptId) {
    if (!scriptId) scriptId = currentModalScriptId;
    if (!scriptId) return;
    
    // Set active script idea for report modal usage if not set
    currentModalScriptId = scriptId;
    
    document.getElementById('reportModal').style.display = 'block';
    // We already have overflow handled by dashboard.css or script-modal.css usually, but let's hide body overflow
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

// Close report modal when clicking outside
window.addEventListener('click', function(event) {
    const modal = document.getElementById('reportModal');
    if (event.target === modal) {
        closeReportModal();
    }
});

async function submitReport() {
    const scriptId = currentModalScriptId;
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

