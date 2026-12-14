document.addEventListener('DOMContentLoaded', function () {
    const postText = document.querySelector('.post-text, .service-content, .project-content');
    if (!postText) return;

    // Enhance tables inside rich-text content (responsive scroll wrapper + header row detection)
    postText.querySelectorAll('table').forEach(function (table) {
        if (!table.parentElement || !table.parentElement.classList.contains('post-table-scroll')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'post-table-scroll';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }

        if (!table.querySelector('th')) {
            const firstRow = table.querySelector('tr');
            if (firstRow) {
                const cells = Array.from(firstRow.querySelectorAll('td'));
                const looksLikeHeader = cells.length > 0 && cells.every(function (cell) {
                    const text = cell.textContent.trim();
                    if (!text) return true;
                    const bold = cell.querySelector('strong, b');
                    return bold && bold.textContent.trim().length >= text.length * 0.8;
                });

                if (looksLikeHeader) {
                    firstRow.classList.add('is-header-row');
                }
            }
        }
    });

    // Select non-empty h2, h3, h4 headings inside the content container
    const tocSlot = document.querySelector('[data-article-toc-slot]');
    const articleLayout = document.querySelector('.greeco-article-layout');
    const headings = Array.from(postText.querySelectorAll('h2, h3, h4')).filter(function (h) {
        return h.textContent.trim().length > 0;
    });
    if (headings.length < 2) {
        if (tocSlot) {
            tocSlot.style.display = 'none';
        }
        if (articleLayout) {
            articleLayout.classList.add('has-no-toc');
        }
        return; // Only show TOC if there are at least 2 headings
    }

    // Vietnamese slugify function for neat anchor IDs
    function slugify(text) {
        let slug = text.toString().toLowerCase().trim();
        const from = "àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ";
        const to   = "aaaaaaaaaaaaaaaaaeeeeeeeeeeeiiiiiooooooooooooooooouuuuuuuuuuuyyyyyd";
        for (let i = 0, l = from.length; i < l; i++) {
            slug = slug.replace(new RegExp(from[i], 'g'), to[i]);
        }
        return slug
            .replace(/[^a-z0-9 -]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    const isStickySlot = Boolean(tocSlot);
    const isMobileViewport = function () {
        return window.matchMedia('(max-width: 991.98px)').matches;
    };

    // Create TOC container
    const tocContainer = document.createElement('div');
    tocContainer.className = isStickySlot
        ? 'post-toc-container greeco-sticky-toc-inner'
        : 'post-toc-container bg-light border rounded-3 p-3 mb-4 shadow-sm';
    tocContainer.id = 'post-toc';

    const tocHeader = document.createElement('div');
    tocHeader.className = 'post-toc-header d-flex justify-content-between align-items-center';

    const isEnglish = (document.documentElement.lang || '').toLowerCase().startsWith('en');
    const tocHeadingText = isEnglish ? 'Table of Contents' : 'Mục lục';
    const tocHideLabel = isEnglish ? 'Collapse' : 'Thu gọn mục lục';
    const tocShowLabel = isEnglish ? 'Expand' : 'Mở rộng mục lục';

    const tocTitle = document.createElement('p');
    tocTitle.className = 'post-toc-title mb-0';
    tocTitle.textContent = tocHeadingText;

    const startCollapsed = isStickySlot && isMobileViewport();

    const toggleBtn = document.createElement('button');
    toggleBtn.className = 'post-toc-toggle-btn';
    toggleBtn.id = 'toc-toggle-btn';
    toggleBtn.setAttribute('type', 'button');
    toggleBtn.setAttribute('aria-expanded', startCollapsed ? 'false' : 'true');
    toggleBtn.setAttribute('aria-controls', 'post-toc-list');
    toggleBtn.setAttribute('aria-label', startCollapsed ? tocShowLabel : tocHideLabel);
    toggleBtn.innerHTML = isStickySlot
        ? `<i class="fa-solid fa-chevron-up post-toc-chevron" aria-hidden="true"></i>`
        : (startCollapsed ? `[${isEnglish ? 'Show' : 'Hiện'}]` : `[${isEnglish ? 'Hide' : 'Ẩn'}]`);

    if (!isStickySlot) {
        toggleBtn.className = 'btn btn-link btn-sm text-decoration-none fw-semibold p-1';
        toggleBtn.setAttribute('data-bs-toggle', 'collapse');
        toggleBtn.setAttribute('data-bs-target', '#post-toc-list');
    }

    tocHeader.appendChild(tocTitle);
    tocHeader.appendChild(toggleBtn);
    tocContainer.appendChild(tocHeader);

    const tocList = document.createElement('ul');
    tocList.className = isStickySlot
        ? 'list-unstyled mb-0 post-toc-list'
        : 'list-unstyled mb-0 collapse show post-toc-list';
    tocList.id = 'post-toc-list';

    if (startCollapsed) {
        tocContainer.classList.add('is-collapsed');
    }

    // Determine top-level heading tag (usually h2; fallback to highest present)
    const uniqueTags = Array.from(new Set(headings.map(h => h.tagName.toLowerCase()))).sort();
    const topLevelTag = uniqueTags[0];
    const usedIds = new Set();

    let currentParentLi = null;
    let currentSublist = null;

    headings.forEach(function (heading) {
        const tagName = heading.tagName.toLowerCase();
        const isTopLevel = tagName === topLevelTag;

        // Ensure the heading has a unique ID
        if (!heading.id) {
            const baseId = slugify(heading.textContent) || `section-${Math.random().toString(36).slice(2, 9)}`;
            let candidateId = baseId;
            let suffix = 2;
            while (usedIds.has(candidateId) || document.getElementById(candidateId)) {
                candidateId = `${baseId}-${suffix++}`;
            }
            heading.id = candidateId;
        }
        usedIds.add(heading.id);

        const li = document.createElement('li');
        li.className = isTopLevel ? 'post-toc-item' : 'post-toc-subitem';

        const a = document.createElement('a');
        a.className = 'post-toc-link';
        a.href = `#${heading.id}`;
        a.textContent = heading.textContent.trim();

        li.appendChild(a);

        if (isTopLevel || !currentParentLi) {
            tocList.appendChild(li);
            currentParentLi = li;
            currentSublist = null;
        } else {
            if (!currentSublist) {
                currentSublist = document.createElement('ul');
                currentSublist.className = 'list-unstyled mb-0 post-toc-sublist';
                currentParentLi.appendChild(currentSublist);
            }
            currentSublist.appendChild(li);
        }
    });

    tocContainer.appendChild(tocList);

    // Mount TOC into sticky sidebar slot when present, otherwise prepend inside content
    if (isStickySlot) {
        tocSlot.appendChild(tocContainer);
    } else {
        postText.insertBefore(tocContainer, postText.firstChild);
    }

    // Toggle functionality
    function setTocCollapsed(collapsed) {
        tocContainer.classList.toggle('is-collapsed', collapsed);
        toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        toggleBtn.setAttribute('aria-label', collapsed ? tocShowLabel : tocHideLabel);
    }

    if (isStickySlot) {
        tocHeader.addEventListener('click', function () {
            if (isMobileViewport()) {
                setTocCollapsed(!tocContainer.classList.contains('is-collapsed'));
            }
        });
    } else {
        tocList.addEventListener('show.bs.collapse', function () {
            toggleBtn.textContent = `[${isEnglish ? 'Hide' : 'Ẩn'}]`;
        });
        tocList.addEventListener('hide.bs.collapse', function () {
            toggleBtn.textContent = `[${isEnglish ? 'Show' : 'Hiện'}]`;
        });
    }

    // Smooth scrolling to headings with offset
    const tocLinks = Array.from(tocContainer.querySelectorAll('.post-toc-link'));
    const tocItems = Array.from(tocContainer.querySelectorAll('li'));
    let lastActiveId = null;

    function setActiveLink(activeId, shouldScrollList) {
        if (activeId === lastActiveId) return;
        lastActiveId = activeId;

        // Clear all active states
        tocItems.forEach(function (item) {
            item.classList.remove('is-active');
        });
        tocLinks.forEach(function (link) {
            link.classList.remove('active');
        });

        let activeLinkEl = null;
        if (activeId) {
            activeLinkEl = tocLinks.find(function (link) {
                return link.getAttribute('href') === `#${activeId}`;
            }) || null;
        }

        if (activeLinkEl) {
            activeLinkEl.classList.add('active');
            const activeLi = activeLinkEl.closest('li');
            if (activeLi) {
                activeLi.classList.add('is-active');
                // Parent-child sync: also highlight parent H2 item when a sub-item is active
                const parentSublist = activeLi.closest('.post-toc-sublist');
                if (parentSublist && parentSublist.parentElement) {
                    parentSublist.parentElement.classList.add('is-active');
                }
            }
        }

        // Keep active item visible inside scrollable TOC without hijacking page scroll
        if (shouldScrollList && activeLinkEl && isStickySlot && !isMobileViewport()) {
            const listRect = tocList.getBoundingClientRect();
            const linkRect = activeLinkEl.getBoundingClientRect();
            const outAbove = linkRect.top < listRect.top + 16;
            const outBelow = linkRect.bottom > listRect.bottom - 16;
            if (outAbove || outBelow) {
                const targetScrollTop =
                    tocList.scrollTop +
                    (linkRect.top - listRect.top) -
                    (tocList.clientHeight / 2) +
                    (activeLinkEl.offsetHeight / 2);
                tocList.scrollTo({
                    top: Math.max(0, targetScrollTop),
                    behavior: 'smooth'
                });
            }
        }
    }

    tocLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href').substring(1);
            const targetElement = document.getElementById(targetId);

            if (targetElement) {
                const header = document.querySelector('header');
                const headerOffset = header ? header.offsetHeight + 28 : 112;
                const elementPosition = targetElement.getBoundingClientRect().top + window.scrollY;
                const offsetPosition = elementPosition - headerOffset;

                setActiveLink(targetId, false);

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });

                // Auto-collapse TOC on mobile after selecting a section
                if (isStickySlot && isMobileViewport()) {
                    setTocCollapsed(true);
                }

                // Update address bar hash without page jump
                history.pushState(null, null, `#${targetId}`);
            }
        });
    });

    // ScrollSpy (rAF-throttled)
    function updateScrollState() {
        const header = document.querySelector('header');
        const headerOffset = header ? header.offsetHeight + 40 : 130;
        const scrollPosition = window.scrollY + headerOffset + 10;
        let activeHeading = headings[0] || null;

        for (let i = 0; i < headings.length; i++) {
            const heading = headings[i];
            const headingTop = heading.getBoundingClientRect().top + window.scrollY;

            if (scrollPosition >= headingTop) {
                activeHeading = heading;
            } else {
                break;
            }
        }

        // If at bottom of page, highlight the last heading
        if ((window.innerHeight + window.scrollY) >= document.documentElement.scrollHeight - 20) {
            if (headings.length > 0) {
                activeHeading = headings[headings.length - 1];
            }
        }

        setActiveLink(activeHeading ? activeHeading.id : null, true);
    }

    let scrollTicking = false;
    window.addEventListener('scroll', function () {
        if (!scrollTicking) {
            scrollTicking = true;
            window.requestAnimationFrame(function () {
                updateScrollState();
                scrollTicking = false;
            });
        }
    }, { passive: true });

    // Run once on load
    updateScrollState();

    // Smooth scroll to hash on page load if present (helps with dynamic heading IDs)
    if (window.location.hash) {
        setTimeout(function() {
            const targetId = decodeURIComponent(window.location.hash.substring(1));
            const targetElement = document.getElementById(targetId);
            if (targetElement) {
                const header = document.querySelector('header');
                const headerOffset = header ? header.offsetHeight + 35 : 125;
                const elementPosition = targetElement.getBoundingClientRect().top + window.scrollY;
                const offsetPosition = elementPosition - headerOffset;

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }
        }, 500); // Wait for DOM generation and styling to settle
    }

    // Copy Share Link logic
    const copyBtn = document.getElementById('copy-share-link');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            const url = this.getAttribute('data-url');
            
            function copyToClipboard(text) {
                if (navigator.clipboard && window.isSecureContext) {
                    return navigator.clipboard.writeText(text);
                } else {
                    const textArea = document.createElement("textarea");
                    textArea.value = text;
                    const yPosition = window.pageYOffset || document.documentElement.scrollTop;
                    textArea.style.position = "absolute";
                    textArea.style.top = yPosition + "px";
                    textArea.style.left = "-9999px";
                    textArea.style.opacity = "0";
                    document.body.appendChild(textArea);
                    textArea.focus({ preventScroll: true });
                    textArea.select();
                    return new Promise((resolve, reject) => {
                        try {
                            const successful = document.execCommand('copy');
                            if (successful) {
                                resolve();
                            } else {
                                reject(new Error('execCommand failed'));
                            }
                        } catch (err) {
                            reject(err);
                        }
                        document.body.removeChild(textArea);
                    });
                }
            }

            copyToClipboard(url).then(function () {
                copyBtn.classList.add('show-tooltip');
                setTimeout(function () {
                    copyBtn.classList.remove('show-tooltip');
                }, 2000);
            }).catch(function (err) {
                console.error('Không thể sao chép liên kết: ', err);
            });
        });
    }
});
