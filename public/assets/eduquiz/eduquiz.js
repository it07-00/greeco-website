const csrf = document.querySelector('meta[name="csrf-token"]').content;
const letter = (index) => 'ABCDEF'[index];

function cleanOptionText(text, index) {
    const raw = String(text ?? '').trim();
    const key = letter(index);
    if (!key) return raw;
    return raw.replace(new RegExp('^' + key + '\\s*[.):-]\\s+', 'i'), '');
}

function toast(title, icon = 'success') {
    if (!window.Swal || !title) return;
    const isMobile = window.matchMedia('(max-width: 639px)').matches;
    window.Swal.fire({
        toast: true,
        position: isMobile ? 'top' : 'top-end',
        icon,
        title,
        showConfirmButton: false,
        timer: icon === 'error' ? 4200 : 2600,
        timerProgressBar: true,
    });
}

async function confirmDialog(text, {title = 'Xác nhận thao tác', confirmText = 'Đồng ý', danger = false} = {}) {
    if (!window.Swal) return window.confirm(text);
    const result = await window.Swal.fire({
        icon: danger ? 'warning' : 'question',
        title,
        text,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Hủy',
        confirmButtonColor: danger ? '#be123c' : '#0a7b5c',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
    });
    return result.isConfirmed;
}

function element(tag, className, label) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (label !== undefined) node.textContent = label;
    return node;
}

function button(label, action, kind = 'quiet') {
    const tokens = kind.split(/\s+/).filter(Boolean);
    const classes = ['btn'];
    if (tokens.includes('primary')) classes.push('btn-success');
    else if (tokens.includes('danger-outline')) classes.push('btn-outline-danger');
    else if (tokens.includes('danger')) classes.push('btn-danger');
    else classes.push('btn-outline-secondary', 'bg-white');
    if (tokens.includes('sm')) classes.push('btn-sm');
    for (const token of tokens) {
        if (!['primary', 'quiet', 'danger', 'danger-outline', 'sm'].includes(token)) {
            classes.push(token);
        }
    }
    const node = element('button', classes.join(' '), label);
    node.type = 'button';
    node.dataset.action = action;
    return node;
}

async function request(url, data) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: AbortSignal.timeout(10000),
        ...(data === undefined ? {} : {
            method: 'POST',
            body: JSON.stringify(data),
            keepalive: true,
        }),
        headers: {
            Accept: 'application/json',
            ...(data === undefined ? {} : {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}),
        },
    });
    if (!response.ok || response.redirected) {
        const body = await response.json().catch(() => ({}));
        const error = new Error(response.status === 419
            ? 'Phiên trình duyệt hết hạn. Hãy tải lại trang.'
            : response.status === 403 || response.redirected
                ? 'Phiên truy cập đã hết hạn. Hãy mở lại trang từ liên kết của giảng viên.'
                : body.message || 'Không xử lý được yêu cầu. Vui lòng thử lại.');
        error.status = response.redirected ? 403 : response.status;
        throw error;
    }
    return response.status === 204 ? null : response.json();
}

function startArena(root) {
    const host = root.dataset.quiz === 'host';
    const board = root.querySelector('[data-board]');
    const actions = root.querySelector('[data-actions]');
    const feedback = root.querySelector('[data-feedback]');
    const saveStatus = root.querySelector('[data-save-status]');
    const stageProgress = root.querySelector('[data-stage-progress]');
    const stageProgressText = root.querySelector('[data-stage-progress-text]');
    const stageProgressBar = root.querySelector('[data-stage-progress-bar]');
    const stageDock = root.querySelector('.stage-dock');
    const meta = root.querySelector('[data-meta]');
    const timer = root.querySelector('[data-timer]');
    const count = root.querySelector('[data-count]');
    const phase = root.querySelector('[data-phase]');
    const chart = root.querySelector('[data-chart]');
    const leaders = root.querySelector('[data-leaders]');
    const analyticsPanel = root.querySelector('[data-analytics]');
    const participantsPanel = root.querySelector('[data-participants]');
    const feedbackModal = root.querySelector('[data-feedback-modal]');
    const feedbackForm = root.querySelector('[data-feedback-form]');
    const feedbackStars = root.querySelector('[data-feedback-stars]');
    const feedbackRatingLabel = root.querySelector('[data-feedback-rating-label]');
    const feedbackCommentInput = root.querySelector('[data-feedback-comment]');
    const feedbackError = root.querySelector('[data-feedback-error]');
    const feedbackSubmitBtn = root.querySelector('[data-feedback-submit]');
    const ratingLabels = {
        1: '1/5 sao · Rất chưa hài lòng',
        2: '2/5 sao · Chưa hài lòng',
        3: '3/5 sao · Bình thường',
        4: '4/5 sao · Hài lòng',
        5: '5/5 sao · Rất hài lòng',
    };
    const phases = {
        lobby: 'Phòng chờ', open: 'Đang mở', paused: 'Tạm dừng',
        closed: 'Đã khóa câu hỏi', revealed: 'Đã hiện đáp án', finished: 'Đã kết thúc',
    };
    const pending = new Map();
    const selfChoices = new Map();
    let state;
    let renderKey;
    let questionIndex = 0;
    let initializedIndex = false;
    let deadline;
    let saving = false;
    let busy = false;
    let serial = 0;
    let disconnected = false;
    let chartOpen = false;
    let leadersOpen = false;
    let analyticsOpen = false;
    let participantsOpen = false;
    let autoOpenedAnalytics = false;
    let feedbackAutoOpened = false;
    let feedbackRating = 0;
    let feedbackSubmitting = false;

    function paintStars(value) {
        if (!feedbackStars) return;
        feedbackStars.querySelectorAll('[data-star]').forEach((btn) => {
            const starVal = Number(btn.dataset.star);
            btn.classList.toggle('is-active', starVal <= value);
            btn.setAttribute('aria-checked', String(starVal === feedbackRating));
        });
        if (feedbackRatingLabel) {
            feedbackRatingLabel.textContent = value > 0
                ? (ratingLabels[value] || value + '/5 sao')
                : 'Chọn số sao đánh giá';
            feedbackRatingLabel.classList.toggle('has-rating', value > 0);
        }
    }

    function setFeedbackModalError(text) {
        if (!feedbackError) return;
        feedbackError.textContent = text || '';
        feedbackError.hidden = !text;
    }

    function openFeedbackModal() {
        if (!feedbackModal || host) return;
        feedbackRating = Number(state?.feedback?.rating || 0);
        if (feedbackCommentInput) {
            feedbackCommentInput.value = state?.feedback?.comment || '';
        }
        paintStars(feedbackRating);
        setFeedbackModalError('');
        feedbackModal.hidden = false;
        document.body.classList.add('has-modal');
        const firstFocus = feedbackStars?.querySelector('[data-star="' + (feedbackRating || 5) + '"]');
        if (firstFocus) firstFocus.focus();
    }

    function closeFeedbackModal() {
        if (!feedbackModal) return;
        feedbackModal.hidden = true;
        document.body.classList.remove('has-modal');
    }

    function buildCommunityQrSection() {
        const zaloSrc = root.dataset.qrZalo;
        const fbSrc = root.dataset.qrFacebook;
        if (!zaloSrc && !fbSrc) return null;

        const section = element('section', 'card shadow-sm border rounded-3 mt-3 mx-auto w-100 community-qr-section');
        const body = element('div', 'card-body p-3 p-sm-4 text-center');
        body.append(
            element('h2', 'h5 fw-bold mb-1', 'Kết nối cùng cộng đồng GREECO'),
            element('p', 'text-muted small mb-3', 'Quét mã QR bên dưới để tham gia nhóm Zalo và theo dõi trang Facebook chính thức của GREECO.'),
        );

        const grid = element('div', 'row g-3 justify-content-center');
        const cards = [
            {
                src: zaloSrc,
                badgeClass: 'badge bg-success mb-2',
                badge: 'Nhóm Zalo',
                title: 'Nhóm Zalo GREECO',
                desc: 'Cập nhật tài liệu đào tạo, trao đổi chuyên môn & lịch sự kiện mới nhất.',
                alt: 'Mã QR Nhóm Zalo GREECO',
            },
            {
                src: fbSrc,
                badgeClass: 'badge bg-warning text-dark mb-2',
                badge: 'Facebook',
                title: 'Facebook GREECO',
                desc: 'Theo dõi tin tức, hoạt động và các khóa đào tạo từ Viện GREECO.',
                alt: 'Mã QR Facebook GREECO',
            },
        ];

        cards.forEach((item) => {
            if (!item.src) return;
            const col = element('div', 'col-12 col-sm-6');
            const card = element('article', 'p-3 bg-light border rounded-3 h-100 d-flex flex-column align-items-center');
            card.append(element('span', item.badgeClass, item.badge));
            const frame = element('div', 'community-qr-frame bg-white border rounded-3 p-2 mb-2');
            const img = element('img', 'img-fluid rounded');
            img.src = item.src;
            img.alt = item.alt;
            img.loading = 'lazy';
            frame.append(img);
            card.append(
                frame,
                element('h3', 'h6 fw-bold mb-1', item.title),
                element('p', 'text-muted small mb-0', item.desc),
            );
            col.append(card);
            grid.append(col);
        });

        body.append(grid);
        section.append(body);
        return section;
    }

    function buildFeedbackBanner() {
        const banner = element('div', 'card shadow-sm border-success rounded-3 mt-3 mx-auto w-100 feedback-banner' + (state.feedback ? ' bg-success-soft' : ''));
        const body = element('div', 'card-body p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2');
        const info = element('div', 'd-flex flex-column');
        if (state.feedback) {
            const stars = '★'.repeat(state.feedback.rating) + '☆'.repeat(Math.max(0, 5 - state.feedback.rating));
            info.append(
                element('strong', 'small', 'Cảm ơn bạn đã đánh giá bài giảng!'),
                element('span', 'text-warning fw-bold', stars + ' (' + state.feedback.rating + '/5)'),
            );
            const editBtn = button('Chỉnh sửa đánh giá', 'open-feedback', 'quiet sm');
            body.append(info, editBtn);
        } else {
            info.append(
                element('strong', 'small', 'Bạn thấy bài giảng hôm nay thế nào?'),
                element('span', 'text-muted small', 'Dành 10 giây đánh giá để giúp GREECO hoàn thiện hơn.'),
            );
            const openBtn = button('Đánh giá bài giảng', 'open-feedback', 'primary sm');
            body.append(info, openBtn);
        }
        banner.append(body);
        return banner;
    }

    function message(text, error = false) {
        feedback.textContent = text;
        feedback.toggleAttribute('data-error', error);
    }

    function setSaveBadge(stateName) {
        if (!saveStatus) return;
        if (!stateName) {
            saveStatus.hidden = true;
            saveStatus.textContent = '';
            delete saveStatus.dataset.saving;
            return;
        }
        saveStatus.hidden = false;
        if (stateName === 'saving') {
            saveStatus.dataset.saving = 'true';
            saveStatus.textContent = 'Đang lưu…';
        } else {
            delete saveStatus.dataset.saving;
            saveStatus.textContent = '✓ Đã lưu';
        }
    }

    function secondsLeft() {
        return deadline === null ? null : Math.max(0, Math.ceil((deadline - performance.now()) / 1000));
    }

    function currentSelfChoices() {
        const q = state?.questions?.[questionIndex];
        if (!q) return [];
        return selfChoices.get(q.position) ?? q.choices ?? [];
    }

    function syncSelfButtons() {
        if (host || state?.mode !== 'self' || state?.phase !== 'open') return;
        const answered = currentSelfChoices().length > 0;
        const nextBtn = actions.querySelector('[data-action="next-question"]');
        const submitBtn = actions.querySelector('[data-action="submit"]');
        const clearBtn = actions.querySelector('[data-action="clear"]');
        if (nextBtn) nextBtn.disabled = busy || !answered;
        if (submitBtn) submitBtn.disabled = busy || !answered;
        if (clearBtn) clearBtn.hidden = !answered;
        syncSelfProgress();
    }

    function syncSelfProgress() {
        if (host || state?.mode !== 'self' || state?.phase !== 'open' || !state.questions?.length) {
            if (stageProgress) stageProgress.hidden = true;
            return;
        }
        const total = state.questions.length;
        const answeredCount = state.questions.filter((q) => {
            const picked = selfChoices.get(q.position) ?? q.choices ?? [];
            return picked.length > 0;
        }).length;
        const pct = Math.round((100 * answeredCount) / total);

        if (stageProgress) {
            stageProgress.hidden = false;
            if (stageProgressText) stageProgressText.textContent = 'Đã trả lời ' + answeredCount + '/' + total + ' câu';
            if (stageProgressBar) stageProgressBar.style.width = pct + '%';
        }

        const wrap = board.querySelector('[data-self-progress]');
        if (wrap) {
            const label = wrap.querySelector('[data-self-progress-label]');
            const bar = wrap.querySelector('[data-self-progress-bar]');
            if (label) label.textContent = 'Tiến độ: đã trả lời ' + answeredCount + '/' + total + ' câu (' + pct + '%)';
            if (bar) bar.style.width = pct + '%';
        }

        const nav = board.querySelector('[data-question-nav]');
        if (nav) {
            const firstUnanswered = state.questions.findIndex((q) => {
                const picked = selfChoices.get(q.position) ?? q.choices ?? [];
                return picked.length === 0;
            });
            const maxReachable = firstUnanswered === -1 ? total - 1 : Math.max(questionIndex, firstUnanswered);
            nav.querySelectorAll('[data-jump-index]').forEach((pill) => {
                const idx = Number(pill.dataset.jumpIndex);
                const q = state.questions[idx];
                const picked = q ? (selfChoices.get(q.position) ?? q.choices ?? []) : [];
                const isDone = picked.length > 0;
                const isCurrent = idx === questionIndex;
                pill.classList.toggle('is-answered', isDone);
                pill.classList.toggle('is-current', isCurrent);
                pill.disabled = busy || (!isDone && idx > maxReachable);
                if (isCurrent) {
                    pill.setAttribute('aria-current', 'step');
                } else {
                    pill.removeAttribute('aria-current');
                }
            });
        }
    }

    function clock() {
        if (!state) return;
        const seconds = state.phase === 'paused' ? state.pausedSeconds : secondsLeft();
        let time = '';
        if (seconds !== null && seconds !== undefined && ['open', 'paused'].includes(state.phase)) {
            time = 'Còn ' + Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        }
        if (timer) {
            if (timer.textContent !== time) timer.textContent = time;
            timer.toggleAttribute('data-urgent', Boolean(seconds !== null && seconds <= 10 && state.phase === 'open'));
        }
        if (state.phase === 'open' && !host) {
            board.querySelectorAll('[data-choice], [data-send]').forEach((node) => {
                node.disabled = seconds === 0 || busy || node.dataset.locked === 'true';
            });
        }
    }

    function placeholder(title, detail, badgeText) {
        const panel = element('div', 'card shadow-sm border rounded-3 mx-auto w-100 arena placeholder');
        const body = element('div', 'card-body p-4 text-center d-flex flex-column align-items-center gap-2');
        if (badgeText) {
            body.append(element('span', 'badge bg-success rounded-pill fs-5 px-4 py-2', badgeText));
        }
        body.append(element('h2', 'h4 fw-bold mb-0', title), element('p', 'text-muted mb-0', detail));
        panel.append(body);
        return panel;
    }

    function questionPanel(question) {
        const panel = element('section', host ? 'card bg-light border rounded-3 p-3 arena' : 'arena arena-stage-panel flex-grow-1 d-flex flex-column justify-content-between gap-3');
        const top = element('div', 'd-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 arena-top');
        top.append(element('span', 'badge bg-light text-dark border py-2 px-2', 'Câu ' + (question.position + 1) + ' / ' + state.total));
        if (!host && question.multiple) {
            top.append(element('span', 'badge bg-success-soft text-success border py-2 px-2', 'Chọn nhiều đáp án'));
        }

        if (!host) {
            const zone = element('div', 'stage-question-zone d-flex flex-column align-items-center justify-content-center gap-2');
            if (question.image) {
                const frame = element('div', 'bg-white border rounded-3 p-2 shadow-sm stage-image-frame');
                const image = element('img', 'img-fluid rounded question-image');
                image.src = question.image;
                image.alt = 'Ảnh minh họa câu ' + (question.position + 1);
                frame.append(image);
                zone.append(frame);
            }
            const banner = element('div', 'card shadow-sm border rounded-3 w-100 stage-prompt-banner');
            const bannerBody = element('div', 'card-body p-3 p-md-4');
            bannerBody.append(top, element('h2', 'h5 fw-bold mb-0 stage-prompt-title', question.prompt));
            banner.append(bannerBody);
            zone.append(banner);
            panel.append(zone);
        } else {
            panel.append(top, element('h2', 'h5 fw-bold mb-3 stage-prompt-title', question.prompt));
            if (question.image) {
                const image = element('img', 'img-fluid rounded border bg-white p-2 mb-3 d-block mx-auto question-image');
                image.src = question.image;
                image.alt = 'Ảnh minh họa câu ' + (question.position + 1);
                panel.append(image);
            }
        }

        const form = element('form', host ? '' : 'stage-options-form');
        form.dataset.position = question.position;
        const options = element('div', 'row g-2 options');
        const selected = selfChoices.get(question.position) ?? question.choices ?? [];
        const locked = state.phase !== 'open' || (state.mode === 'live' && question.choices !== null);
        question.options.forEach((option, index) => {
            const col = element('div', 'col-12 col-md-6 d-flex option-col');
            const choice = element(host ? 'div' : 'label', 'option w-100');
            choice.dataset.optionIndex = String(index);
            if (!host) {
                const input = element('input');
                input.type = question.multiple ? 'checkbox' : 'radio';
                input.name = 'choice';
                input.value = index;
                input.checked = selected.includes(index);
                input.disabled = locked;
                input.dataset.choice = '';
                input.dataset.locked = locked;
                choice.append(input);
            }
            choice.append(
                element('span', 'option-key', letter(index)),
                element('span', 'option-text', cleanOptionText(option, index)),
            );
            if (question.correct?.includes(index)) {
                choice.dataset.correct = '';
                choice.append(element('span', 'badge bg-success choice-status', 'Đáp án đúng'));
            }
            col.append(choice);
            options.append(col);
        });
        form.append(options);
        if (!host && !locked && state.mode === 'live') {
            const send = button('Gửi đáp án', 'send', 'primary');
            send.type = 'submit';
            send.dataset.send = '';
            form.append(send);
        } else if (!host && !locked && state.mode === 'self' && !stageProgress) {
            const clearBtn = button('Bỏ chọn đáp án', 'clear', 'quiet sm mt-2');
            clearBtn.hidden = selected.length === 0;
            clearBtn.dataset.clearChoice = '';
            form.append(clearBtn);
        }
        if (!host && state.mode === 'live' && question.choices !== null) {
            form.append(element('div', 'alert alert-success py-2 px-3 mt-2 mb-0 small', 'Đã ghi nhận đáp án của bạn.'));
        }
        panel.append(form);
        if (question.explanation) {
            panel.append(element('div', 'alert alert-light border py-2 px-3 mt-2 mb-0 small explanation', question.explanation));
        }
        return panel;
    }

    function render() {
        const selfPaced = !host && state.mode === 'self';
        const signature = JSON.stringify([state.phase, state.version, state.attempt,
            selfPaced ? questionIndex : state.questions, state.result, state.feedback ?? null]);
        if (signature === renderKey) return;
        renderKey = signature;
        board.replaceChildren();
        actions.replaceChildren();
        root.dataset.phaseState = state.phase;
        if (stageProgress) stageProgress.hidden = true;

        if (state.phase === 'finished') {
            setSaveBadge('');
            const result = state.result;
            const pct = result && result.total > 0 ? Math.round((100 * result.score) / result.total) : null;
            board.append(placeholder(
                'Đã hoàn thành',
                result
                    ? 'Bạn trả lời đúng ' + result.score + '/' + result.total + ' câu' + (pct !== null ? ' (' + pct + '%).' : '.')
                    : 'Kết quả đã được ghi nhận.',
                result ? result.score + '/' + result.total + ' điểm' : undefined,
            ));
            if (!host) {
                if (feedbackModal) board.append(buildFeedbackBanner());
                const qrSection = buildCommunityQrSection();
                if (qrSection) board.append(qrSection);
                if (feedbackModal && !state.feedback && !feedbackAutoOpened) {
                    feedbackAutoOpened = true;
                    openFeedbackModal();
                }
            }
            if (!host && state.review?.length) {
                const reviewWrap = element('section', 'mt-3 mx-auto w-100 review-section');
                reviewWrap.append(element('h2', 'h5 fw-bold mb-2', 'Xem lại bài làm & đáp án đúng'));
                const list = element('div', 'd-flex flex-column gap-3');
                state.review.forEach((item) => {
                    const card = element('article', 'card shadow-sm border rounded-3 ' + (item.isCorrect ? 'border-success' : item.answered ? 'border-danger' : ''));
                    const cardBody = element('div', 'card-body p-3');
                    const head = element('div', 'd-flex align-items-center justify-content-between gap-2 mb-2');
                    head.append(
                        element('span', 'small fw-bold text-secondary text-uppercase', 'Câu ' + (item.position + 1) + '/' + state.total),
                        element(
                            'span',
                            'badge ' + (item.isCorrect ? 'bg-success' : item.answered ? 'bg-danger' : 'bg-secondary'),
                            item.isCorrect ? 'Đúng' : item.answered ? 'Sai' : 'Chưa trả lời',
                        ),
                    );
                    cardBody.append(head, element('h3', 'h6 fw-bold mb-2 text-break review-prompt', item.prompt));
                    if (item.image) {
                        const img = element('img', 'img-fluid rounded border mb-2 question-image');
                        img.src = item.image;
                        img.alt = 'Ảnh minh họa câu ' + (item.position + 1);
                        cardBody.append(img);
                    }
                    const opts = element('ul', 'list-group mb-0');
                    item.options.forEach((text, index) => {
                        const picked = item.choices.includes(index);
                        const isRight = item.correct.includes(index);
                        const li = element('li', 'list-group-item py-2 d-flex flex-wrap align-items-center justify-content-between gap-2'
                            + (isRight ? ' list-group-item-success fw-bold' : '')
                            + (picked && !isRight ? ' list-group-item-danger fw-bold' : ''));
                        li.append(element('span', 'small text-break', letter(index) + '. ' + cleanOptionText(text, index)));
                        if (picked && isRight) {
                            li.append(element('span', 'badge bg-success', 'Bạn chọn · Đúng'));
                        } else if (isRight) {
                            li.append(element('span', 'badge bg-success', 'Đáp án đúng'));
                        } else if (picked) {
                            li.append(element('span', 'badge bg-danger', 'Bạn chọn'));
                        }
                        opts.append(li);
                    });
                    cardBody.append(opts);
                    if (item.explanation) {
                        cardBody.append(element('div', 'mt-2 p-2 px-3 bg-light border rounded-3 small text-muted explanation', 'Giải thích: ' + item.explanation));
                    }
                    card.append(cardBody);
                    list.append(card);
                });
                reviewWrap.append(list);
                board.append(reviewWrap);
            }
            if (host && participantsPanel) actions.append(button('Học viên (' + state.members + ')', 'participants'));
            if (host && state.mode === 'live') actions.append(button('Bảng xếp hạng', 'leaders'));
            if (host && state.analytics) actions.append(button('Phổ điểm & Tỉ lệ đúng từng câu', 'analytics'));
            if (state.retry) actions.append(button('Làm lại (' + (state.attemptLimit - state.attempt) + ' lượt còn lại)', 'retry', 'primary'));
            if (stageDock) stageDock.hidden = stageProgress?.hidden && actions.childElementCount === 0;
            return;
        }
        if (state.phase === 'lobby') {
            const self = state.mode === 'self';
            board.append(placeholder(self ? 'Phòng tự làm đang mở' : 'Phòng chờ',
                self ? 'Học viên có thể mở liên kết để làm bài ngay.'
                    : host ? 'Chia sẻ mã QR hoặc mã PIN để học viên tham gia.' : 'Bài thi sẽ xuất hiện khi giảng viên bắt đầu.'));
            if (host && !self) actions.append(button('Bắt đầu', 'start', 'primary'));
            if (host && participantsPanel) actions.append(button('Học viên (' + state.members + ')', 'participants'));
            if (host && self && state.analytics) actions.append(button('Phổ điểm & Tỉ lệ đúng từng câu', 'analytics'));
        } else {
            if (selfPaced && state.questions.length > 1) {
                if (!stageProgress) {
                    const progress = element('div', 'self-progress');
                    progress.dataset.selfProgress = '';
                    const label = element('span', 'self-progress-label', '');
                    label.dataset.selfProgressLabel = '';
                    const track = element('div', 'self-progress-track');
                    const bar = element('div', 'self-progress-bar');
                    bar.dataset.selfProgressBar = '';
                    track.append(bar);
                    progress.append(label, track);
                    board.append(progress);
                }
                const nav = element('nav', 'question-jump-bar');
                nav.setAttribute('aria-label', 'Danh sách câu hỏi');
                nav.dataset.questionNav = '';
                state.questions.forEach((q, idx) => {
                    const pill = element('button', 'question-jump-pill', String(idx + 1));
                    pill.type = 'button';
                    pill.dataset.action = 'jump-question';
                    pill.dataset.jumpIndex = String(idx);
                    pill.setAttribute('aria-label', 'Câu ' + (idx + 1));
                    nav.append(pill);
                });
                board.append(nav);
            }
            const questions = selfPaced ? state.questions.slice(questionIndex, questionIndex + 1) : state.questions;
            for (const question of questions) board.append(questionPanel(question));
            syncSelfProgress();
            const activePill = board.querySelector('.question-jump-pill.is-current');
            if (activePill) {
                activePill.scrollIntoView({block: 'nearest', inline: 'center'});
            }
        }

        if (host) {
            if (state.phase !== 'lobby' && participantsPanel) actions.append(button('Học viên (' + state.members + ')', 'participants'));
            if (state.phase === 'open') actions.append(button('Tạm dừng', 'pause'), button('Kết thúc câu', 'close'));
            if (state.phase === 'paused') actions.append(button('Tiếp tục', 'resume', 'primary'), button('Kết thúc câu', 'close'));
            if (state.phase === 'closed') actions.append(button('Hiện đáp án', 'reveal', 'primary'));
            if (['closed', 'revealed'].includes(state.phase)) {
                actions.append(button('Hiện kết quả', 'chart'), button('Bảng xếp hạng', 'leaders'));
                if (state.questions[0].position + 1 < state.total) actions.append(button('Chuyển câu', 'next', 'primary'));
            }
            actions.append(button('Kết thúc phiên', 'finish', 'danger'));
        } else if (selfPaced && state.phase === 'open') {
            const hasNext = questionIndex + 1 < state.questions.length;
            const answered = currentSelfChoices().length > 0;
            if (stageProgress) {
                const clearBtn = button('Bỏ chọn', 'clear', 'quiet sm');
                clearBtn.hidden = !answered;
                actions.append(clearBtn);
            }
            if (questionIndex > 0) actions.append(button('Quay lại', 'previous-question'));
            if (hasNext) {
                const nextBtn = button('Tiếp theo', 'next-question', 'primary');
                nextBtn.disabled = !answered;
                actions.append(nextBtn);
            } else {
                const submitBtn = button('Nộp bài', 'submit', 'primary');
                submitBtn.disabled = !answered;
                actions.append(submitBtn);
            }
        }
        if (stageDock) stageDock.hidden = Boolean(stageProgress?.hidden) && actions.childElementCount === 0;
    }

    function drawStats() {
        if (!host) return;
        const question = state.questions[0];
        const showChart = chartOpen && question && ['closed', 'revealed'].includes(state.phase);
        const showLeaders = leadersOpen && ['closed', 'revealed', 'finished'].includes(state.phase);
        const showAnalytics = Boolean(analyticsPanel && analyticsOpen && state.analytics);
        const showParticipants = Boolean(participantsPanel && participantsOpen);
        chart.hidden = !showChart;
        leaders.hidden = !showLeaders;
        if (analyticsPanel) analyticsPanel.hidden = !showAnalytics;
        if (participantsPanel) participantsPanel.hidden = !showParticipants;
        if (showParticipants) {
            participantsPanel.replaceChildren();
            participantsPanel.append(element('h2', 'h6 fw-bold mb-2', 'Học viên trong phòng (' + state.members + ')'));
            const rows = state.participants || [];
            if (!rows.length) {
                participantsPanel.append(element('p', 'text-muted small mb-0', 'Chưa có học viên nào tham gia phòng thi.'));
            } else {
                const list = element('ul', 'list-group');
                rows.forEach((p) => {
                    const li = element('li', 'list-group-item py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2');
                    const info = element('div', 'small');
                    info.append(element('strong', '', p.name));
                    if (p.company) {
                        info.append(element('span', 'text-muted', ' · ' + p.company));
                    }
                    const statusText = p.finished
                        ? (p.score !== null ? p.score + '/' + p.total + ' điểm' : 'Hoàn thành')
                        : 'Đang làm · Lượt ' + p.attempt;
                    const badge = element('span', 'badge ' + (p.finished ? 'bg-success' : 'bg-secondary'), statusText);
                    li.append(info, badge);
                    list.append(li);
                });
                participantsPanel.append(list);
                if (state.members > rows.length) {
                    participantsPanel.append(element('p', 'text-muted small mt-2 mb-0', 'Đang hiển thị ' + rows.length + ' học viên mới nhất trên tổng số ' + state.members + '.'));
                }
            }
        }
        if (showChart) {
            chart.replaceChildren(element('h2', 'h6 fw-bold mb-2', 'Tỷ lệ lựa chọn đáp án'));
            if (state.correctRate !== null && state.correctRate !== undefined) {
                chart.append(element(
                    'p',
                    'text-muted small mb-2',
                    'Tỉ lệ trả lời đúng câu này: ' + state.correctCount + '/' + state.answered + ' lượt (' + state.correctRate + '%)',
                ));
            }
            const list = element('div', 'd-flex flex-column gap-2');
            question.options.forEach((option, index) => {
                const votes = state.counts[index] ?? 0;
                const percent = state.answered ? Math.round(100 * votes / state.answered) : 0;
                const row = element('div', 'chart-row small fw-bold');
                row.dataset.optionIndex = String(index);
                const track = element('div', 'progress mt-1');
                track.style.height = '10px';
                track.setAttribute('aria-hidden', 'true');
                const bar = element('div', 'progress-bar chart-bar');
                bar.style.width = percent + '%';
                track.append(bar);
                row.append(element('span', 'd-block text-break', letter(index) + '. ' + cleanOptionText(option, index) + ' · ' + votes + ' lượt (' + percent + '%)'), track);
                list.append(row);
            });
            chart.append(list);
        }
        if (showLeaders) {
            const list = element('ol', 'list-group list-group-numbered');
            state.leaders.forEach((row) => list.append(element('li', 'list-group-item py-2 px-3 small fw-bold', row.label + ' · ' + row.score + ' điểm')));
            leaders.replaceChildren(element('h2', 'h6 fw-bold mb-2', 'Bảng xếp hạng'), list.childElementCount ? list : element('p', 'text-muted small mb-0', 'Chưa có điểm được ghi nhận.'));
        }
        if (showAnalytics) {
            const summary = state.analytics.summary;
            const qStats = state.analytics.questions;
            analyticsPanel.replaceChildren();
            analyticsPanel.append(element('h2', 'h6 fw-bold mb-2', 'Phổ điểm & Tỉ lệ đúng từng câu'));

            const kpi = element('div', 'd-flex flex-wrap gap-2 mb-3');
            kpi.append(
                element('span', 'badge bg-success py-2 px-2', 'Hoàn thành: ' + summary.completed + ' lượt'),
                element('span', 'badge bg-light text-dark border py-2 px-2', 'Điểm cao nhất: ' + (summary.highest_percent !== null ? summary.highest_score + '/' + summary.highest_total + ' (' + summary.highest_percent + '%)' : '—')),
                element('span', 'badge bg-light text-dark border py-2 px-2', 'Điểm TB: ' + (summary.average !== null ? summary.average + '%' : '—')),
            );
            analyticsPanel.append(kpi);

            if (summary.completed > 0) {
                const distTitle = element('h3', 'h6 fw-bold mt-2 mb-2', 'Phổ điểm');
                const distWrap = element('div', 'd-flex flex-column gap-2');
                summary.distribution.forEach((band) => {
                    const row = element('div', 'row g-2 align-items-center small');
                    const colTrack = element('div', 'col-8 col-sm-6');
                    const track = element('div', 'progress');
                    track.style.height = '10px';
                    const bar = element('div', 'progress-bar ' + (band.is_peak ? 'bg-success' : 'bg-primary'));
                    bar.style.width = band.percent + '%';
                    track.append(bar);
                    colTrack.append(track);
                    row.append(
                        element('div', 'col-12 col-sm-3 fw-bold', band.label),
                        colTrack,
                        element('div', 'col-4 col-sm-3 text-end fw-bold', band.count + ' lượt (' + band.percent + '%)'),
                    );
                    distWrap.append(row);
                });
                analyticsPanel.append(distTitle, distWrap);
            }

            if (qStats?.questions?.length) {
                const qTitle = element('h3', 'h6 fw-bold mt-3 mb-2', 'Tỉ lệ đúng từng câu');
                const qList = element('div', 'd-flex flex-column gap-2');
                qStats.questions.forEach((q) => {
                    const row = element('div', 'row g-2 align-items-center small');
                    const colTrack = element('div', 'col-8 col-sm-5');
                    const track = element('div', 'progress');
                    track.style.height = '10px';
                    const barColor = q.level === 'high' ? 'bg-success' : (q.level === 'medium' ? 'bg-warning' : 'bg-danger');
                    const bar = element('div', 'progress-bar ' + barColor);
                    bar.style.width = (q.correct_rate ?? 0) + '%';
                    track.append(bar);
                    colTrack.append(track);
                    const labelText = 'Câu ' + q.number + ': ' + (q.prompt.length > 48 ? q.prompt.slice(0, 48) + '…' : q.prompt);
                    const valText = q.correct_rate !== null ? q.correct + '/' + q.answered + ' (' + q.correct_rate + '%)' : 'Chưa có lượt';
                    row.append(
                        element('div', 'col-12 col-sm-4 fw-bold text-break', labelText),
                        colTrack,
                        element('div', 'col-4 col-sm-3 text-end fw-bold', valText),
                    );
                    qList.append(row);
                });
                analyticsPanel.append(qTitle, qList);
            }
        }
        const participantsBtn = actions.querySelector('[data-action="participants"]');
        if (participantsBtn) {
            participantsBtn.textContent = 'Học viên (' + state.members + ')';
            participantsBtn.setAttribute('aria-expanded', Boolean(showParticipants));
        }
        actions.querySelector('[data-action="chart"]')?.setAttribute('aria-expanded', Boolean(showChart));
        actions.querySelector('[data-action="leaders"]')?.setAttribute('aria-expanded', Boolean(showLeaders));
        actions.querySelector('[data-action="analytics"]')?.setAttribute('aria-expanded', Boolean(showAnalytics));
    }

    async function refresh() {
        const id = ++serial;
        const started = performance.now();
        const incoming = await request(root.dataset.state);
        if (id !== serial) return;
        if (state?.questions[0]?.position !== incoming.questions[0]?.position) chartOpen = false;
        if (state?.attempt !== incoming.attempt) {
            questionIndex = 0;
            initializedIndex = false;
            selfChoices.clear();
            pending.clear();
        }
        state = incoming;
        if (!host && state.mode === 'self' && state.phase === 'open' && !initializedIndex && state.questions.length) {
            const firstUnanswered = state.questions.findIndex((q) => !q.choices || q.choices.length === 0);
            questionIndex = firstUnanswered === -1 ? state.questions.length - 1 : firstUnanswered;
            initializedIndex = true;
        }
        if (host && state.phase === 'finished' && state.analytics && !autoOpenedAnalytics) {
            analyticsOpen = true;
            autoOpenedAnalytics = true;
        }
        deadline = state.deadline ? (started + performance.now()) / 2 + Date.parse(state.deadline) - Date.parse(state.now) : null;
        phase.textContent = phases[state.phase] ?? state.phase;
        if (meta) meta.hidden = false;
        if (count) {
            count.textContent = state.members + ' học viên' + (host && state.questions.length
                ? ' · ' + state.answered + ' đã trả lời'
                : host && state.completed !== null ? ' · ' + state.completed + ' lượt đã nộp' : '');
        }
        if (disconnected) message('Đã kết nối lại.');
        disconnected = false;

        render();
        drawStats();
        clock();
    }

    async function flush() {
        if (saving) return;
        saving = true;
        try {
            while (pending.size && state.phase === 'open') {
                const [position, choices] = pending.entries().next().value;
                await request(root.dataset.answer, {position, choices});
                if (pending.get(position) === choices) pending.delete(position);
            }
            if (!pending.size) {
                setSaveBadge('saved');
                if (!feedback.hasAttribute('data-error')) message('');
            }
        } catch (error) {
            setSaveBadge('');
            if (error.status === 409) {
                pending.clear();
                await refresh().catch(() => {});
            }
            message(error.status === 409 ? error.message : 'Chưa lưu được lựa chọn. Hệ thống sẽ thử lại khi kết nối ổn định.', true);
        } finally {
            saving = false;
        }
    }

    async function poll() {
        try {
            if (!busy) await refresh();
            if (pending.size && !busy && state.phase === 'open') void flush();
        } catch (error) {
            if (error.status === 404) {
                serial++;
                state = undefined;
                pending.clear();
                if (meta) meta.hidden = true;
                phase.textContent = 'Đã đóng';
                board.replaceChildren(placeholder('Phòng thi không còn khả dụng', 'Mã PIN và liên kết của phòng này không còn sử dụng được.'));
                actions.replaceChildren();
                if (host) {
                    chart.hidden = leaders.hidden = true;
                    if (analyticsPanel) analyticsPanel.hidden = true;
                    if (participantsPanel) participantsPanel.hidden = true;
                }
                message('');
                return;
            }
            disconnected = true;
            message(error.status === 403 ? error.message : 'Đang kết nối lại với phòng thi…', true);
            if (error.status === 403) return;
        }
        if (state?.phase !== 'finished' || state.retry) {
            window.setTimeout(poll, document.hidden ? 8000 : state?.mode === 'self' ? 4000 : 1800);
        }
    }

    function formChoices(form) {
        return [...form.querySelectorAll('input:checked')].map((node) => Number(node.value));
    }

    function save(form) {
        const position = Number(form.dataset.position);
        const choices = formChoices(form);
        // Keep the last local selection even after autosave removes it from the queue.
        selfChoices.set(position, choices);
        pending.set(position, choices);
        const clearBtn = form.querySelector('[data-clear-choice]');
        if (clearBtn) clearBtn.hidden = choices.length === 0;
        syncSelfButtons();
        if (!feedback.hasAttribute('data-error')) message('');
        setSaveBadge('saving');
        void flush();
    }

    async function perform(action, data = {}) {
        if (busy) return;
        busy = true;
        actions.querySelectorAll('button').forEach((node) => { node.disabled = true; });
        clock();
        try {
            if (action === 'submit') {
                if (saving) {
                    message('Đang lưu đáp án. Hãy thử nộp lại sau khi lưu xong.');
                    return;
                }
                if (pending.size) await flush();
                if (pending.size) return;
            }
            const endpoint = host ? 'control' : action;
            await request(root.dataset[endpoint], host ? {action, version: state.version} : data);
            message(action === 'answer' ? 'Đã gửi đáp án.' : '');
            await refresh();
        } catch (error) {
            await refresh().catch(() => {});
            message(error.message, true);
            toast(error.message, 'error');
        } finally {
            busy = false;
            actions.querySelectorAll('button').forEach((node) => { node.disabled = false; });
            clock();
            syncSelfButtons();
        }
    }

    if (feedbackStars) {
        feedbackStars.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-star]');
            if (!btn) return;
            feedbackRating = Number(btn.dataset.star);
            paintStars(feedbackRating);
            setFeedbackModalError('');
        });
        feedbackStars.addEventListener('mouseover', (event) => {
            const btn = event.target.closest('[data-star]');
            if (btn) paintStars(Number(btn.dataset.star));
        });
        feedbackStars.addEventListener('mouseleave', () => {
            paintStars(feedbackRating);
        });
    }

    if (feedbackModal) {
        feedbackModal.addEventListener('click', (event) => {
            if (event.target === feedbackModal || event.target.closest('[data-feedback-close]')) {
                closeFeedbackModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !feedbackModal.hidden) closeFeedbackModal();
        });
    }

    root.addEventListener('change', (event) => {
        if (event.target.matches('[data-choice]') && state.mode === 'self') save(event.target.form);
    });
    root.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (event.target === feedbackForm) {
            if (feedbackSubmitting) return;
            if (!feedbackRating || feedbackRating < 1 || feedbackRating > 5) {
                setFeedbackModalError('Vui lòng chọn số sao đánh giá bài giảng.');
                return;
            }
            feedbackSubmitting = true;
            setFeedbackModalError('');
            if (feedbackSubmitBtn) {
                feedbackSubmitBtn.disabled = true;
                feedbackSubmitBtn.textContent = 'Đang gửi…';
            }
            try {
                const payload = {
                    rating: feedbackRating,
                    comment: feedbackCommentInput ? feedbackCommentInput.value.trim() : '',
                };
                const res = await request(root.dataset.feedbackUrl, payload);
                if (state) state.feedback = res?.feedback ?? {rating: feedbackRating, comment: payload.comment || null};
                closeFeedbackModal();
                render();
                toast('Cảm ơn bạn đã gửi đánh giá bài giảng!', 'success');
            } catch (error) {
                setFeedbackModalError(error.message || 'Không gửi được đánh giá. Vui lòng thử lại.');
            } finally {
                feedbackSubmitting = false;
                if (feedbackSubmitBtn) {
                    feedbackSubmitBtn.disabled = false;
                    feedbackSubmitBtn.textContent = 'Gửi đánh giá';
                }
            }
            return;
        }
        if (host || state.mode !== 'live') return;
        const choices = formChoices(event.target);
        if (!choices.length) {
            toast('Chọn đáp án trước khi gửi.', 'warning');
            return message('Chọn đáp án trước khi gửi.', true);
        }
        void perform('answer', {position: Number(event.target.dataset.position), choices});
    });
    root.addEventListener('click', async (event) => {
        const target = event.target.closest('[data-action]');
        if (!target) return;
        const action = target.dataset.action;
        if (action === 'send') return;
        if (action === 'open-feedback') {
            openFeedbackModal();
            return;
        }
        if (action === 'jump-question') {
            if (busy || target.disabled) return;
            const nextIdx = Number(target.dataset.jumpIndex);
            if (Number.isNaN(nextIdx) || nextIdx === questionIndex || nextIdx < 0 || nextIdx >= (state?.questions?.length || 0)) {
                return;
            }
            if (pending.size) {
                await flush();
                if (pending.size) return;
            }
            questionIndex = nextIdx;
            render();
            clock();
            syncSelfButtons();
            const heading = board.querySelector('h2');
            if (heading) {
                heading.tabIndex = -1;
                heading.focus({preventScroll: true});
            }
            if (window.scrollY > 60) {
                window.scrollTo({top: 0, behavior: 'smooth'});
            }
            return;
        }
        if (action === 'previous-question' || action === 'next-question') {
            if (busy) return;
            if (action === 'next-question' && currentSelfChoices().length === 0) {
                toast('Hãy chọn đáp án cho câu hiện tại trước khi qua câu tiếp theo.', 'warning');
                message('Hãy chọn đáp án cho câu hiện tại trước khi qua câu tiếp theo.', true);
                return;
            }
            if (action === 'next-question' && pending.size) {
                await flush();
                if (pending.size) return;
            }
            questionIndex += action === 'next-question' ? 1 : -1;
            render();
            clock();
            syncSelfButtons();
            const heading = board.querySelector('h2');
            if (heading) {
                heading.tabIndex = -1;
                heading.focus({preventScroll: true});
            }
            if (window.scrollY > 60) {
                window.scrollTo({top: 0, behavior: 'smooth'});
            }
            return;
        }
        if (action === 'clear') {
            if (secondsLeft() === 0 || busy) return;
            const form = target.closest('form') || board.querySelector('form[data-position]');
            if (!form) return;
            form.querySelectorAll('input:checked').forEach((input) => { input.checked = false; });
            save(form);
            return;
        }
        if (action === 'chart' || action === 'leaders' || action === 'analytics' || action === 'participants') {
            if (action === 'chart') chartOpen = !chartOpen;
            else if (action === 'leaders') leadersOpen = !leadersOpen;
            else if (action === 'participants') participantsOpen = !participantsOpen;
            else analyticsOpen = !analyticsOpen;
            drawStats();
            return;
        }
        if (action === 'finish' && !(await confirmDialog('Kết thúc phiên và chốt kết quả cho tất cả học viên?', {title: 'Kết thúc phiên thi', confirmText: 'Kết thúc', danger: true}))) return;
        if (action === 'submit' && !(await confirmDialog('Nộp và chấm điểm bài làm hiện tại?', {title: 'Nộp bài thi', confirmText: 'Nộp bài'}))) return;
        if (action === 'retry' && !(await confirmDialog('Bắt đầu lượt làm bài mới ngay bây giờ?', {title: 'Làm lại bài thi', confirmText: 'Bắt đầu'}))) return;
        void perform(action);
    });
    window.setInterval(clock, 250);
    void poll();
}

function startBuilder(builder) {
    const list = builder.querySelector('[data-question-list]');
    const feedback = builder.querySelector('[data-builder-feedback]');
    const totalBadge = builder.querySelector('[data-selected-total]');
    const searchInput = builder.querySelector('[data-picker-search]');
    const selectAll = builder.querySelector('[data-picker-all]');
    const addSelectedBtn = builder.querySelector('[data-add-selected]');
    const pickerItems = [...builder.querySelectorAll('[data-picker-item]')];

    function existingIds() {
        return new Set([...list.querySelectorAll('input[name="questions[]"]')].map((input) => input.value));
    }

    function appendQuestion(id, label) {
        const item = element('li', 'list-group-item p-2 px-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2');
        item.dataset.questionId = id;
        const input = element('input');
        input.type = 'hidden';
        input.name = 'questions[]';
        input.value = id;
        const controls = element('div', 'd-flex gap-1 align-self-end align-self-sm-center flex-shrink-0');
        for (const [text, action, kind] of [['Lên', 'up', 'quiet sm'], ['Xuống', 'down', 'quiet sm'], ['Bỏ', 'remove', 'danger-outline sm']]) {
            const control = button(text, action, kind);
            control.dataset.order = action;
            controls.append(control);
        }
        item.append(input, element('span', 'small fw-bold text-break flex-grow-1', label), controls);
        list.append(item);
    }

    function syncPicker() {
        const added = existingIds();
        if (totalBadge) totalBadge.textContent = added.size + ' câu trong đề';

        const visibleChecks = [];
        let checkedCount = 0;
        pickerItems.forEach((row) => {
            const check = row.querySelector('[data-picker-check]');
            const badge = row.querySelector('[data-picker-badge]');
            const isAdded = added.has(check.value);
            row.classList.toggle('is-added', isAdded);
            check.disabled = isAdded;
            if (isAdded) check.checked = false;
            if (badge) badge.hidden = !isAdded;
            if (!row.hidden && !isAdded) {
                visibleChecks.push(check);
            }
            if (!isAdded && check.checked) {
                checkedCount++;
            }
        });

        if (selectAll) {
            const visibleChecked = visibleChecks.filter((c) => c.checked).length;
            selectAll.disabled = visibleChecks.length === 0;
            selectAll.checked = visibleChecks.length > 0 && visibleChecked === visibleChecks.length;
            selectAll.indeterminate = visibleChecked > 0 && visibleChecked < visibleChecks.length;
        }
        if (addSelectedBtn) {
            addSelectedBtn.disabled = checkedCount === 0;
            addSelectedBtn.textContent = checkedCount > 0 ? '+ Thêm ' + checkedCount + ' câu đã chọn' : '+ Thêm câu đã chọn';
        }
    }

    searchInput?.addEventListener('input', () => {
        const term = searchInput.value.trim().toLowerCase();
        pickerItems.forEach((row) => {
            const prompt = row.dataset.prompt || '';
            row.hidden = term !== '' && !prompt.includes(term);
        });
        syncPicker();
    });

    selectAll?.addEventListener('change', () => {
        pickerItems.forEach((row) => {
            if (row.hidden) return;
            const check = row.querySelector('[data-picker-check]');
            if (!check.disabled) check.checked = selectAll.checked;
        });
        syncPicker();
    });

    builder.addEventListener('change', (event) => {
        if (event.target.matches('[data-picker-check]')) {
            syncPicker();
        }
    });

    builder.addEventListener('click', (event) => {
        const target = event.target;
        if (target.matches('[data-add-selected]')) {
            const added = existingIds();
            let count = 0;
            pickerItems.forEach((row) => {
                const check = row.querySelector('[data-picker-check]');
                if (!check.checked || check.disabled || added.has(check.value)) return;
                appendQuestion(check.value, row.querySelector('.picker-item-text').textContent);
                check.checked = false;
                count++;
            });
            if (!count) {
                toast('Chọn ít nhất một câu hỏi để thêm.', 'warning');
                return;
            }
            syncPicker();
            feedback.textContent = 'Đã thêm ' + count + ' câu hỏi vào bộ đề.';
            toast('Đã thêm ' + count + ' câu hỏi vào bộ đề.', 'success');
            return;
        }
        if (target.matches('[data-add-all-questions]')) {
            const added = existingIds();
            let count = 0;
            pickerItems.forEach((row) => {
                if (row.hidden) return;
                const check = row.querySelector('[data-picker-check]');
                if (added.has(check.value)) return;
                appendQuestion(check.value, row.querySelector('.picker-item-text').textContent);
                count++;
            });
            if (!count) {
                toast('Tất cả câu hỏi đang hiện đã có trong bộ đề.', 'info');
                return;
            }
            syncPicker();
            feedback.textContent = 'Đã thêm ' + count + ' câu hỏi vào bộ đề.';
            toast('Đã thêm ' + count + ' câu hỏi vào bộ đề.', 'success');
            return;
        }
        if (target.matches('[data-clear-questions]')) {
            if (!list.children.length) {
                toast('Bộ đề hiện đang trống.', 'info');
                return;
            }
            confirmDialog('Xóa toàn bộ câu hỏi khỏi danh sách bộ đề này?', {
                title: 'Xóa câu khỏi bộ đề',
                confirmText: 'Xóa hết',
                danger: true,
            }).then((confirmed) => {
                if (!confirmed) return;
                list.replaceChildren();
                syncPicker();
                feedback.textContent = 'Đã xóa toàn bộ câu hỏi khỏi bộ đề.';
                toast('Đã xóa toàn bộ câu hỏi khỏi bộ đề.', 'success');
            });
            return;
        }
        if (!target.matches('[data-order]')) return;
        const item = target.closest('li');
        if (target.dataset.order === 'up' && item.previousElementSibling) {
            item.previousElementSibling.before(item);
            target.focus();
        } else if (target.dataset.order === 'down' && item.nextElementSibling) {
            item.nextElementSibling.after(item);
            target.focus();
        } else if (target.dataset.order === 'remove') {
            item.remove();
            syncPicker();
        }
        feedback.textContent = 'Đã cập nhật thứ tự câu hỏi.';
    });

    syncPicker();
}

function startBulkScope(scope) {
    const items = [...scope.querySelectorAll('[data-bulk-item]')];
    if (!items.length) return;
    const selectAll = scope.querySelector('[data-bulk-all]');
    const bar = scope.querySelector('[data-bulk-bar]');
    const countBadge = scope.querySelector('[data-bulk-count]');
    const clearBtn = scope.querySelector('[data-bulk-clear]');
    const submitBtn = scope.querySelector('[data-bulk-submit]');
    const form = scope.querySelector('[data-bulk-form]');
    const inputsWrap = scope.querySelector('[data-bulk-inputs]');
    const attachForm = scope.querySelector('[data-bulk-attach-form]');
    const attachBtn = scope.querySelector('[data-bulk-attach-submit]');
    const attachInputsWrap = scope.querySelector('[data-bulk-attach-inputs]');
    const extraForms = [...scope.querySelectorAll('[data-bulk-extra-form]')];

    function selectedItems() {
        return items.filter((item) => item.checked);
    }

    function sync() {
        const chosen = selectedItems();
        const total = items.length;
        const count = chosen.length;
        if (selectAll) {
            selectAll.checked = count > 0 && count === total;
            selectAll.indeterminate = count > 0 && count < total;
        }
        if (bar) bar.classList.toggle('has-selection', count > 0);
        if (countBadge) countBadge.textContent = 'Đã chọn ' + count;
        if (clearBtn) clearBtn.hidden = count === 0;
        if (submitBtn) {
            submitBtn.disabled = count === 0;
            submitBtn.textContent = count > 0 ? 'Xóa đã chọn (' + count + ')' : 'Xóa đã chọn';
        }
        if (attachBtn) {
            attachBtn.disabled = count === 0;
            attachBtn.textContent = count > 0 ? 'Gắn vào bộ đề (' + count + ')' : 'Gắn vào bộ đề';
        }
        extraForms.forEach((extraForm) => {
            const btn = extraForm.querySelector('[data-bulk-extra-submit]');
            if (!btn) return;
            const defaultLabel = btn.dataset.labelDefault || btn.textContent;
            if (!btn.dataset.labelDefault) btn.dataset.labelDefault = defaultLabel;
            btn.disabled = count === 0;
            btn.textContent = count > 0
                ? (btn.dataset.labelSelected ? btn.dataset.labelSelected.replace('{count}', String(count)) : defaultLabel + ' (' + count + ')')
                : defaultLabel;
        });
        items.forEach((item) => {
            item.closest('[data-bulk-row]')?.classList.toggle('is-selected', item.checked);
        });
    }

    selectAll?.addEventListener('change', () => {
        items.forEach((item) => { item.checked = selectAll.checked; });
        sync();
    });

    items.forEach((item) => item.addEventListener('change', sync));

    clearBtn?.addEventListener('click', () => {
        items.forEach((item) => { item.checked = false; });
        sync();
    });

    attachForm?.addEventListener('submit', (event) => {
        const chosen = selectedItems();
        if (!chosen.length) {
            event.preventDefault();
            toast('Chọn ít nhất một câu hỏi để gắn vào bộ đề.', 'warning');
            return;
        }
        attachInputsWrap.replaceChildren();
        chosen.forEach((item) => {
            const hidden = element('input');
            hidden.type = 'hidden';
            hidden.name = 'ids[]';
            hidden.value = item.value;
            attachInputsWrap.append(hidden);
        });
    });

    extraForms.forEach((extraForm) => {
        extraForm.addEventListener('submit', async (event) => {
            if (extraForm.dataset.confirmed === 'true') {
                extraForm.dataset.confirmed = '';
                return;
            }
            const chosen = selectedItems();
            if (!chosen.length) {
                event.preventDefault();
                toast('Chọn ít nhất một mục để thực hiện.', 'warning');
                return;
            }
            const extraInputs = extraForm.querySelector('[data-bulk-extra-inputs]');
            if (extraForm.dataset.confirmTemplate) {
                event.preventDefault();
                const msg = extraForm.dataset.confirmTemplate.replace('{count}', String(chosen.length));
                if (!(await confirmDialog(msg, {
                    title: extraForm.dataset.confirmTitle || 'Xác nhận thao tác hàng loạt',
                    confirmText: extraForm.dataset.confirmButton || 'Xác nhận',
                    danger: extraForm.dataset.confirmDanger === 'true',
                }))) {
                    return;
                }
                if (extraInputs) {
                    extraInputs.replaceChildren();
                    chosen.forEach((item) => {
                        const hidden = element('input');
                        hidden.type = 'hidden';
                        hidden.name = 'ids[]';
                        hidden.value = item.value;
                        extraInputs.append(hidden);
                    });
                }
                extraForm.dataset.confirmed = 'true';
                extraForm.submit();
                return;
            }
            if (extraInputs) {
                extraInputs.replaceChildren();
                chosen.forEach((item) => {
                    const hidden = element('input');
                    hidden.type = 'hidden';
                    hidden.name = 'ids[]';
                    hidden.value = item.value;
                    extraInputs.append(hidden);
                });
            }
        });
    });

    form?.addEventListener('submit', async (event) => {
        if (form.dataset.confirmed === 'true') {
            form.dataset.confirmed = '';
            return;
        }
        event.preventDefault();
        const chosen = selectedItems();
        if (!chosen.length) {
            toast('Chọn ít nhất một mục để xóa.', 'warning');
            return;
        }
        const template = form.dataset.confirmTemplate || 'Xóa {count} mục đã chọn?';
        const message = template.replace('{count}', String(chosen.length));
        if (!(await confirmDialog(message, {title: 'Xác nhận xóa hàng loạt', confirmText: 'Xóa đã chọn', danger: true}))) {
            return;
        }
        inputsWrap.replaceChildren();
        chosen.forEach((item) => {
            const hidden = element('input');
            hidden.type = 'hidden';
            hidden.name = 'ids[]';
            hidden.value = item.value;
            inputsWrap.append(hidden);
        });
        form.dataset.confirmed = 'true';
        form.submit();
    });

    sync();
}

document.querySelectorAll('[data-quiz]').forEach(startArena);
document.querySelectorAll('[data-quiz-builder]').forEach(startBuilder);
document.querySelectorAll('[data-bulk-scope]').forEach(startBulkScope);
document.querySelectorAll('[data-room-form]').forEach((form) => {
    const options = form.querySelector('[data-self-settings]');
    const mode = form.elements.namedItem('mode');
    const sync = () => {
        options.hidden = mode.value !== 'self';
        options.querySelectorAll('input').forEach((input) => { input.disabled = options.hidden; });
    };
    mode.addEventListener('change', sync);
    sync();
});
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        if (form.dataset.confirmed === 'true') {
            form.dataset.confirmed = '';
            return;
        }
        event.preventDefault();
        if (await confirmDialog(form.dataset.confirm, {title: 'Xác nhận xóa / thực hiện', confirmText: 'Xác nhận', danger: true})) {
            form.dataset.confirmed = 'true';
            form.submit();
        }
    });
});
document.querySelectorAll('[data-copy]').forEach((target) => {
    const originalText = target.textContent;
    target.addEventListener('click', async () => {
        try {
            const value = target.dataset.copy;
            await navigator.clipboard.writeText(value);
            target.textContent = '✓ Đã sao chép';
            toast(/^\d{8}$/.test(value) ? 'Đã sao chép mã PIN.' : 'Đã sao chép liên kết phòng thi.', 'success');
            window.setTimeout(() => { target.textContent = originalText; }, 2200);
        } catch {
            toast('Không thể tự động sao chép. Hãy chọn và sao chép thủ công.', 'warning');
        }
    });
});
document.querySelectorAll('[data-fullscreen-toggle]').forEach((btn) => {
    const shell = btn.closest('.arena-shell');
    if (!shell) return;
    const syncLabel = () => {
        const active = document.fullscreenElement === shell || shell.classList.contains('is-projector');
        btn.textContent = active ? 'Thoát trình chiếu' : 'Trình chiếu';
    };
    btn.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement === shell) {
                await document.exitFullscreen();
            } else if (shell.requestFullscreen && !shell.classList.contains('is-projector')) {
                await shell.requestFullscreen();
            } else {
                shell.classList.toggle('is-projector');
            }
        } catch {
            shell.classList.toggle('is-projector');
        }
        syncLabel();
    });
    document.addEventListener('fullscreenchange', syncLabel);
});

document.querySelectorAll('[data-group-toggle]').forEach((header) => {
    const groupId = header.dataset.groupToggle;
    const toggle = () => {
        const collapsed = header.classList.toggle('is-collapsed');
        header.setAttribute('aria-expanded', String(!collapsed));
        document.querySelectorAll('tr[data-group-item="' + groupId + '"]').forEach((row) => {
            row.hidden = collapsed;
        });
    };
    header.addEventListener('click', toggle);
    header.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            toggle();
        }
    });
});

document.querySelectorAll('.pin-input:not([readonly])').forEach((pinInput) => {
    pinInput.addEventListener('paste', (event) => {
        const pasted = (event.clipboardData || window.clipboardData)?.getData('text') || '';
        const digits = pasted.replace(/\D+/g, '').slice(0, 8);
        if (digits) {
            event.preventDefault();
            pinInput.value = digits;
        }
    });
    pinInput.addEventListener('input', () => {
        const cleaned = pinInput.value.replace(/\D+/g, '').slice(0, 8);
        if (pinInput.value !== cleaned) {
            pinInput.value = cleaned;
        }
    });
});

document.querySelectorAll('.module-nav a[aria-current="page"]').forEach((activeNav) => {
    activeNav.scrollIntoView({block: 'nearest', inline: 'center'});
});

if (document.body.dataset.flashNotice) {
    toast(document.body.dataset.flashNotice, 'success');
}
if (document.body.dataset.flashError && window.Swal) {
    window.Swal.fire({
        icon: 'error',
        title: 'Vui lòng kiểm tra thông tin',
        text: document.body.dataset.flashError,
        confirmButtonColor: '#0a7b5c',
        confirmButtonText: 'Đã hiểu',
    });
}
