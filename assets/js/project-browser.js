/* global jQuery, boxProjectsBrowser */
(function ($) {
    'use strict';

    $(function () {
        $('.box-project-browser').each(function () {
            initBrowser($(this));
        });
    });

    function initBrowser($browser) {
        const state = {
            projectId: $browser.data('project-id'),
            projectName: $browser.data('project-name') || 'Project Files',
            breadcrumbs: [],
        };

        const $breadcrumbs = $browser.find('.box-project-browser__breadcrumbs');
        const $items = $browser.find('.box-project-browser__items');
        const $status = $browser.find('.box-project-browser__status');

        if (!state.projectId) {
            showError('Could not identify this project.');
            return;
        }

        $browser.on('click', '.box-project-browser__folder', function () {
            openFolder($(this).data('id'), $(this).data('name'), false);
        });

        $browser.on('keydown', '.box-project-browser__folder', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                $(this).trigger('click');
            }
        });

        $browser.on('click', '.box-project-browser__download', function (event) {
            event.stopPropagation();
            downloadFile($(this).data('id'), $(this).data('name'));
        });

        $browser.on('click', '.box-project-browser__root', function () {
            state.breadcrumbs = [];
            fetchFolder('');
        });

        $browser.on('click', '.box-project-browser__crumb', function () {
            const index = parseInt($(this).data('index'), 10);
            const crumb = state.breadcrumbs[index];
            if (!crumb) {
                return;
            }
            state.breadcrumbs = state.breadcrumbs.slice(0, index + 1);
            fetchFolder(crumb.folderId);
        });

        fetchFolder('');

        function openFolder(folderId, name, isRoot) {
            if (isRoot) {
                state.breadcrumbs = [];
            } else {
                state.breadcrumbs.push({ folderId, name });
            }
            fetchFolder(folderId);
        }

        function fetchFolder(folderId) {
            showStatus('Loading files...');
            renderBreadcrumbs();

            $.ajax({
                url: boxProjectsBrowser.ajaxUrl,
                method: 'POST',
                data: {
                    action: boxProjectsBrowser.getFolderAction,
                    nonce: boxProjectsBrowser.nonce,
                    project_id: state.projectId,
                    folder_id: folderId || '',
                },
                success: function (response) {
                    if (!response.success) {
                        showError(response.data && response.data.message ? response.data.message : 'Could not load files.');
                        return;
                    }

                    hideStatus();
                    renderItems(response.data.items || []);
                },
                error: function (xhr) {
                    const message = getAjaxErrorMessage(xhr);

                    if (window.console && window.console.error) {
                        window.console.error('Box Projects folder request failed', {
                            status: xhr.status,
                            responseJSON: xhr.responseJSON || null,
                            responseText: xhr.responseText || '',
                        });
                    }

                    showError(message);
                },
            });
        }

        function renderItems(items) {
            if (!items.length) {
                $items.html('<div class="box-project-browser__empty">This folder is empty.</div>');
                return;
            }

            const html = items.map(function (item) {
                if (item.type === 'folder') {
                    return `
                        <div class="box-project-browser__item box-project-browser__folder"
                             data-id="${escHtml(item.id)}"
                             data-name="${escHtml(item.name)}"
                             role="button"
                             tabindex="0">
                            <span class="box-project-browser__type">
                                ${getItemIcon('folder')}
                                <span>Folder</span>
                            </span>
                            <span class="box-project-browser__name">${escHtml(item.name)}</span>
                            <span class="box-project-browser__meta"></span>
                        </div>`;
                }

                const ext = item.name && item.name.indexOf('.') !== -1
                    ? item.name.split('.').pop().toUpperCase()
                    : 'FILE';

                return `
                    <div class="box-project-browser__item box-project-browser__file">
                        <span class="box-project-browser__type">
                            ${getItemIcon('file')}
                            <span>File</span>
                        </span>
                        <span class="box-project-browser__name">${escHtml(item.name)}</span>
                        <span class="box-project-browser__meta">
                            <span>${escHtml(ext)}</span>
                            ${item.size_human ? `<span>${escHtml(item.size_human)}</span>` : ''}
                            ${item.modified_human ? `<span>${escHtml(item.modified_human)}</span>` : ''}
                        </span>
                        <button type="button"
                                class="box-project-browser__download"
                                data-id="${escHtml(item.id)}"
                                data-name="${escHtml(item.name)}">
                            Download
                        </button>
                    </div>`;
            }).join('');

            $items.html(html);
        }

        function renderBreadcrumbs() {
            let html = `<button type="button" class="box-project-browser__root">${escHtml(state.projectName)}</button>`;

            state.breadcrumbs.forEach(function (crumb, index) {
                html += '<span class="box-project-browser__separator">/</span>';
                if (index === state.breadcrumbs.length - 1) {
                    html += `<span class="box-project-browser__current">${escHtml(crumb.name)}</span>`;
                } else {
                    html += `<button type="button" class="box-project-browser__crumb" data-index="${index}">${escHtml(crumb.name)}</button>`;
                }
            });

            $breadcrumbs.html(html);
        }

        function downloadFile(fileId, fileName) {
            const url = boxProjectsBrowser.ajaxUrl
                + '?action=' + encodeURIComponent(boxProjectsBrowser.downloadAction)
                + '&nonce=' + encodeURIComponent(boxProjectsBrowser.nonce)
                + '&project_id=' + encodeURIComponent(state.projectId)
                + '&file_id=' + encodeURIComponent(fileId)
                + '&file_name=' + encodeURIComponent(fileName);

            const $iframe = $('<iframe>')
                .attr('src', url)
                .css({ position: 'absolute', width: 0, height: 0, border: 0, left: '-9999px' })
                .appendTo('body');

            setTimeout(function () {
                $iframe.remove();
            }, 10000);
        }

        function showStatus(message) {
            $status.removeClass('is-error').text(message).show();
            $items.empty();
        }

        function hideStatus() {
            $status.hide().empty();
        }

        function showError(message) {
            $status.addClass('is-error').text(message).show();
            $items.empty();
        }
    }

    function escHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getAjaxErrorMessage(xhr) {
        const responseMessage = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
            ? xhr.responseJSON.data.message
            : '';

        if (responseMessage) {
            return responseMessage;
        }

        const rawResponse = xhr.responseText
            ? xhr.responseText.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
            : '';

        if (rawResponse) {
            return 'Could not load files. Server returned HTTP ' + xhr.status + ': ' + rawResponse.slice(0, 240);
        }

        return 'Could not load files. Server returned HTTP ' + xhr.status + '.';
    }

    function getItemIcon(type) {
        if (type === 'folder') {
            return '<svg class="box-project-browser__type-icon" aria-hidden="true" viewBox="0 0 20 20" focusable="false"><path d="M2.5 5.5A2.5 2.5 0 0 1 5 3h3.1c.6 0 1.2.3 1.6.8l.9 1.2H15A2.5 2.5 0 0 1 17.5 7.5v6A2.5 2.5 0 0 1 15 16H5a2.5 2.5 0 0 1-2.5-2.5v-8Z"/></svg>';
        }

        return '<svg class="box-project-browser__type-icon" aria-hidden="true" viewBox="0 0 20 20" focusable="false"><path d="M5 2.5h6.5L16 7v10.5H5V2.5Zm6 1.8V7.5h3.2L11 4.3Z"/></svg>';
    }
}(jQuery));
