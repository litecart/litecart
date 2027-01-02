/*!
	LiteCart v3.0.0 - Superfast, lightweight e-commerce platform built built with for simplicity.
	Link: https://www.litecart.net/
	License: CC-BY-ND-4.0
	Author: T. Almroth, LiteCart AB
*/

waitFor('jQuery', ($) => {

	// The widget asks the endpoint of the shop, and the endpoint asks the AI gateway, which holds the conversation

	const STATE_KEY = 'litecart_ai_state';
	const POLL_INTERVAL = 1200;
	const DRAFT_DELAY = 250;
	const CONNECTION_INTERVAL = 30000;

	const $widget = $('#ai-chat-widget');

	if (!$widget.length) return;

	// The answer of the model is markdown, and it is rendered by the script
	// beside this one. Without that script the text is shown as it is, but
	// escaped, so an answer cannot bring markup of its own into the panel.
	const markdown = (text) => typeof window.ai_markdown === 'function'
		? window.ai_markdown(text)
		: $('<div>').text(text).html();

	const endpoint = $widget.data('endpoint');

	const $panel = $('#ai-chat-panel');
	const $messages = $('#ai-chat-messages');
	const $status = $('#ai-chat-status');
	const $composer = $('#ai-chat-composer');
	const $input = $('#ai-chat-input');
	const $launcher = $('#ai-chat-launcher');
	const $connection = $('#ai-chat-connection');

	let pollTimer = null;
	let draftTimer = null;
	let connectionTimer = null;

	// The browser may refuse to keep anything, and that is not a reason to stop the widget
	const readState = () => {

		let stored = {};

		try {
			stored = JSON.parse(window.localStorage.getItem(STATE_KEY) || '{}') || {};
		} catch (e) {
			stored = {};
		}

		return {
			conversation: stored.conversation || '',
			open: !!stored.open,
			draft: stored.draft || '',
		};
	};

	const state = readState();

	const writeState = () => {
		try { window.localStorage.setItem(STATE_KEY, JSON.stringify(state)); }
		catch (e) { /* the browser refuses to keep it */ }
	};

	// The wording of the status line comes from the markup, so it follows the language of the shop
	const thinkingLabel = () => $status.data('thinking') || '';

	const setStatus = (text) => {
		if (!text) {
			$status.prop('hidden', true).text('');
			return;
		}
		$status.prop('hidden', false).text(text);
	};

	// The state of the connection to the gateway. The wording of the three states is in the markup, so it follows the language of the shop
	const setConnection = (state) => {
		if (!$connection.length) return;
		$connection.attr('data-state', state);
	};

	// Asks the endpoint of the shop whether the gateway is there, so a merchant learns that the assistant is not reachable before they ask it something
	const checkConnection = () => {

		setConnection('checking');

		return api('ping').then((body) => {

			// The answer says three things: whether the gateway is there, whether it took the key and whether a vendor will answer
			if (!body.gateway || body.refused) setConnection('offline');
			else if (!body.ready) setConnection('degraded');
			else setConnection('online');

			// The reason of the state is worth saying, so the badge tells what
			// is wrong when it is hovered
			if ($connection.length) {
				$connection.attr('title', body.error || $connection.data('help') || '');
			}

			if (body.error) setStatus(body.error);

		}).catch(() => {
			setConnection('offline');
		});
	};

	// The connection is looked at now and then, so a gateway that goes away is noticed while the window is open
	const stopConnectionWatch = () => {
		if (connectionTimer) {
			clearInterval(connectionTimer);
			connectionTimer = null;
		}
	};

	const api = (action, params, method) => new Promise((resolve, reject) => {

		// The CSRF token is added to every request by the framework, so it is not set here
		$.ajax({
			url: endpoint,
			method: method || 'GET',
			data: Object.assign({action: action}, params || {}),
			dataType: 'json',
		}).done((body) => {
			if (body && body.ok === false) {
				// The endpoint answered, but it could not reach the gateway
				setConnection('offline');
				const error = new Error(body.error || 'The assistant could not answer.');
				error.refused = !!body.refused;
				reject(error);
				return;
			}
			setConnection('online');
			resolve(body || {});
		}).fail((xhr) => {
			// The endpoint itself could not answer
			setConnection('offline');
			const body = xhr.responseJSON || {};
			const error = new Error(body.error || 'The assistant could not be reached.');
			// A refusal is the gateway saying no, and what it may have refused is the conversation
			error.refused = xhr.status === 403 || !!body.refused;
			reject(error);
		});
	});

	const messageNode = (role) => {

		const node = document.createElement('div');
		node.className = 'ai-chat-message ai-chat-message-' + role;

		const content = document.createElement('div');
		content.className = 'ai-chat-message-content';

		// The dots that show while the answer is being written
		const typing = document.createElement('span');
		typing.className = 'ai-chat-typing';
		typing.innerHTML = '<i></i><i></i><i></i>';

		node.appendChild(content);
		node.appendChild(typing);

		return node;
	};

	// The messages are drawn from the state of the conversation, so a reload shows the same thing as the page before it
	const render = (messages) => {

		$messages.find('.ai-chat-empty').remove();

		// The question that was shown right away is dropped when the state carries it, so it is not on the screen twice
		$messages.find('[data-pending="1"]').each(function() {
			const text = $(this).attr('data-raw') || '';
			const carried = messages.some((message) => (message.text || '') === text);
			if (carried) $(this).remove();
		});

		messages.forEach((message) => {

			const id = message.id;

			if (id === undefined || id === null) return;

			// The answer of the assistant is markdown, and it is rendered as
			// such. A message that failed carries the reason in the error field,
			// and the reason is what the merchant has to see. The reason is
			// plain text and is kept apart, so a mark in it is not read as a
			// mark.
			const text = message.text || '';
			const error = message.error || '';
			const raw = [text, error].filter(Boolean).join(' — ');

			// A message that is still being written has no text yet, so it is
			// shown as the dots and not as an empty bubble
			const typing = !message.complete && raw === '';

			let node = $messages.find('[data-message-id="' + id + '"]');

			if (!node.length) {
				node = $(messageNode(message.role)).attr('data-message-id', id);
				$messages.append(node);
			}

			const content = node.find('.ai-chat-message-content');

			// The text that is written is kept, so the answer is not written
			// again on every poll
			if (node.attr('data-raw') !== raw) {

				node.attr('data-raw', raw);

				// The markup is put in with the markup of the browser, so
				// nothing in an answer is run as a script
				content.get(0).innerHTML = markdown(text);

				if (error) {
					content.append($('<span class="ai-chat-message-reason"></span>').text(' — ' + error));
				}
			}

			node.toggleClass('ai-chat-message-typing', typing);
			node.toggleClass('ai-chat-message-pending', !message.complete && !typing);
			node.toggleClass('ai-chat-message-error', !!message.error);
		});

		$messages.scrollTop($messages[0].scrollHeight);
	};

	const stopPolling = () => {
		if (pollTimer) {
			clearTimeout(pollTimer);
			pollTimer = null;
		}
	};

	// Reads the state of the conversation. The answer grows in the gateway, so the state is read until the turn is over
	const refresh = () => {

		if (!state.conversation) return Promise.resolve();

		return api('state', {conversation_id: state.conversation}).then((body) => {

			render(body.messages || []);

			const messages = body.messages || [];
			const last = messages.length ? messages[messages.length - 1] : null;
			const running = body.status === 'running';

			if (running || (last && !last.complete)) {
				setStatus(thinkingLabel());
				pollTimer = setTimeout(refresh, POLL_INTERVAL);
				return;
			}

			stopPolling();
			setStatus('');

		}).catch((error) => {
			stopPolling();

			// A conversation the gateway does not recognise is of no use, and keeping it would leave the panel stuck on an error
			if (error.refused) {
				forgetConversation();
			}

			setStatus(error.message);
		});
	};

	// A conversation the gateway does not know is of no use, so it is forgotten and the next question opens a new one
	const forgetConversation = () => {
		state.conversation = '';
		writeState();
		$messages.empty();
	};

	// The window is opened without taking the focus when it is brought back by a page load, because a page that takes the focus on load is in the way
	const open = (focus = true) => {

		// The hidden attribute is read through the property, because the attribute of a boolean element reads as an empty string
		$panel.prop('hidden', false);
		$launcher.attr('aria-expanded', 'true');

		// The window carries the name of the assistant, so the small button that opens it would be a second name for the same thing
		$widget.addClass('ai-chat-open');

		state.open = true;
		writeState();

		if (focus) $input.focus();

		// The conversation that was left open is picked up again, and a turn that was still running carries on being followed
		if (state.conversation) refresh();

		// Whether the gateway is there is looked at now and then
		checkConnection();
		stopConnectionWatch();
		connectionTimer = setInterval(checkConnection, CONNECTION_INTERVAL);
	};

	const close = () => {

		$panel.prop('hidden', true);
		$launcher.attr('aria-expanded', 'false');

		// The small button comes back, because it is the way to the window
		$widget.removeClass('ai-chat-open');

		stopConnectionWatch();

		state.open = false;
		writeState();
	};

	const startNew = () => {

		stopPolling();

		state.conversation = '';
		writeState();

		$messages.empty();
		setStatus('');
		$input.focus();

		// The text that was written is kept, because it was not sent and losing it would be the one thing the widget is there to prevent
	};

	// The draft is written a moment after the last keystroke, because a write on every keystroke is more than the browser needs
	const saveDraft = () => {

		if (draftTimer) clearTimeout(draftTimer);

		draftTimer = setTimeout(() => {
			draftTimer = null;
			state.draft = $input.val() || '';
			writeState();
		}, DRAFT_DELAY);
	};

	// The draft that was not written yet is written when the page goes away
	const flushDraft = () => {

		if (draftTimer) {
			clearTimeout(draftTimer);
			draftTimer = null;
		}

		state.draft = $input.val() || '';
		writeState();
	};

	$launcher.on('click', () => {
		if ($panel.prop('hidden')) open();
		else close();
	});

	$('#ai-chat-close').on('click', close);

	// Asks a question in a conversation. An empty conversation id opens a new one at the gateway
	const ask = (message, conversationId) => api('send', {
		conversation_id: conversationId || '',
		message: message,
	}, 'POST');

	$('#ai-chat-new').on('click', startNew);

	$composer.on('submit', (event) => {

		event.preventDefault();

		// The trim of the string, because jQuery 4 no longer has one
		const message = ($input.val() || '').trim();

		if (!message) return;

		$input.val('');
		$input.css('height', 'auto');

		// The draft is gone once it has been sent
		state.draft = '';
		writeState();

		setStatus(thinkingLabel());

		// The question is on the screen before the answer is asked for
		const pending = $(messageNode('user')).attr('data-pending', '1').attr('data-raw', message);
		pending.find('.ai-chat-message-content').get(0).innerHTML = markdown(message);
		$messages.append(pending);

		const onSent = (body) => {

			state.conversation = body.conversation_id || state.conversation;
			writeState();

			stopPolling();
			pollTimer = setTimeout(refresh, 400);
		};

		const onFailed = (error) => {

			// The conversation the widget remembered is one the gateway does not know, so a new conversation is opened and the question is asked again
			if (error.refused && state.conversation) {
				forgetConversation();
				ask(message, '').then(onSent).catch((retry) => {
					pending.remove();
					setStatus(retry.message);
				});
				return;
			}

			pending.remove();
			setStatus(error.message);
		};

		ask(message, state.conversation).then(onSent).catch(onFailed);
	});

	// The field grows with what is typed into it
	$input.on('input', () => {
		$input.css('height', 'auto');
		$input.css('height', Math.min($input[0].scrollHeight, 140) + 'px');
		saveDraft();
	});

	// Enter sends, Shift+Enter breaks the line
	$input.on('keydown', (event) => {
		if (event.key === 'Enter' && !event.shiftKey) {
			event.preventDefault();
			// An IME confirms the conversion candidate with Enter, so don't send while composing
			if (event.isComposing || event.keyCode === 229) return;
			$composer.trigger('submit');
		}
	});

	// The page may be discarded without a warning, so the draft is written when it is hidden and when it goes away
	document.addEventListener('visibilitychange', () => {
		if (document.visibilityState === 'hidden') flushDraft();
	});

	window.addEventListener('pagehide', flushDraft);

	// The window comes back as it was, with the text that was written and the conversation that was being talked about
	if (state.draft) $input.val(state.draft);

	if (state.open) open(false);

});


// Markdown for the assistant.
//
// The answer of the model is markdown, and a panel that shows it as plain
// text is hard to read. This renders the common parts of markdown into
// HTML, without a library.
//
// The text is escaped before anything else happens, so an answer cannot
// bring markup of its own into the panel. The only tags in the result are
// the ones written here.
//
// The text is read one line at a time, so a block is a block and the text
// in it is not read as a block.

window.ai_markdown = (function() {

	const ESCAPES = {
		'&': '&amp;',
		'<': '&lt;',
		'>': '&gt;',
		'"': '&quot;',
		"'": '&#39;',
	};

	// The text is escaped, so a mark in it is text and not a mark
	const escape = (text) => String(text).replace(/[&<>"']/g, (char) => ESCAPES[char]);

	// A link is only a link when it points somewhere that can be opened
	const linkable = (url) => /^(https?:\/\/|mailto:|tel:)/i.test(url) || /^\/(?!\/)/.test(url);

	// The marks in a line of text
	//
	// The text is escaped here and not before, because a mark of a block
	// is not the same as a mark of a line
	const inline = (text) => {

		const codes = [];
		const links = [];

		text = escape(text);

		// The code is kept aside, so the marks inside it are left alone
		text = text.replace(/`([^`]+)`/g, (match, code) => {
			codes.push(code);
			return '\u0000' + (codes.length - 1) + '\u0000';
		});

		// The links are kept aside as well, so the marks in an address are
		// not read as marks
		text = text.replace(/\[([^\]]*)\]\(([^)\s]+)\)/g, (match, label, url) => {

			if (!linkable(url)) return match;

			links.push('<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + label + '</a>');

			return '\u0001' + (links.length - 1) + '\u0001';
		});

		// An address that stands on its own is a link too
		text = text.replace(/(^|[\s(])(https?:\/\/[^\s<>()]*[^\s<>().,;:!?])/g, (match, before, url) => {

			links.push('<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + url + '</a>');

			return before + '\u0001' + (links.length - 1) + '\u0001';
		});

		text = text.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
		text = text.replace(/(^|[^*\w])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>');
		text = text.replace(/~~([^~]+)~~/g, '<del>$1</del>');

		// The parts that were kept aside go back in
		text = text.replace(/\u0000(\d+)\u0000/g, (match, index) => '<code>' + codes[index] + '</code>');
		text = text.replace(/\u0001(\d+)\u0001/g, (match, index) => links[index]);

		return text;
	};

	// A line that begins a block of its own
	const startsBlock = (line) => {

		return /^\s*(```|~~~)/.test(line)
			|| /^(#{1,6})\s/.test(line)
			|| /^\s*>/.test(line)
			|| /^\s*(?:[-*_]\s*){3,}$/.test(line)
			|| listItem(line) !== null;
	};

	// An item of a list
	const listItem = (line) => {

		const match = line.match(/^(\s*)([-*+]|\d+[.)])\s+(.*)$/);

		if (!match) return null;

		return {
			indent: match[1].replace(/\t/g, '  ').length,
			ordered: /\d/.test(match[2]),
			text: match[3],
		};
	};

	// The cells of a row of a table
	const cells = (line) => {

		const parts = line.trim().split('|');

		if (parts.length && !parts[0].trim()) parts.shift();
		if (parts.length && !parts[parts.length - 1].trim()) parts.pop();

		return parts.map((part) => part.trim());
	};

	// The line that tells the cells of a table from the rest
	const separator = (line) => /\|/.test(line) && /^\s*\|?(\s*:?-+:?\s*\|)+\s*:?-*:?\s*\|?\s*$/.test(line);

	// The items of a list are gathered into a tree, so a list that is
	// indented sits inside the item above it
	const listHtml = (items) => {

		const roots = [];
		const stack = [];

		for (const item of items) {

			while (stack.length && item.indent <= stack[stack.length - 1].indent) stack.pop();

			const node = {text: item.text, ordered: item.ordered, children: []};

			if (stack.length) stack[stack.length - 1].node.children.push(node);
			else roots.push(node);

			stack.push({indent: item.indent, node});
		}

		const render = (nodes) => {

			let html = '';
			let i = 0;

			while (i < nodes.length) {

				const tag = nodes[i].ordered ? 'ol' : 'ul';

				html += '<' + tag + '>';

				while (i < nodes.length && (nodes[i].ordered ? 'ol' : 'ul') === tag) {

					const node = nodes[i];

					html += '<li>' + inline(node.text);

					if (node.children.length) html += render(node.children);

					html += '</li>';

					i++;
				}

				html += '</' + tag + '>';
			}

			return html;
		};

		return render(roots);
	};

	// The blocks of a text
	const blocks = (lines) => {

		const html = [];

		let i = 0;

		while (i < lines.length) {

			const line = lines[i];

			// A line that is empty is nothing
			if (!line.trim()) {
				i++;
				continue;
			}

			// A fence of code
			const fence = line.match(/^\s*(```|~~~)\s*([\w+#.-]*)\s*$/);

			if (fence) {

				const marker = fence[1];
				const language = fence[2] ? ' class="language-' + fence[2] + '"' : '';
				const code = [];

				i++;

				while (i < lines.length && !lines[i].trim().startsWith(marker)) {
					code.push(lines[i]);
					i++;
				}

				i++;

				html.push('<pre><code' + language + '>' + escape(code.join('\n')) + '</code></pre>');

				continue;
			}

			// A heading
			const heading = line.match(/^(#{1,6})\s+(.*)$/);

			if (heading) {

				const level = heading[1].length;

				html.push('<h' + level + '>' + inline(heading[2]) + '</h' + level + '>');

				i++;

				continue;
			}

			// A table
			if (/\|/.test(line) && i + 1 < lines.length && separator(lines[i + 1])) {

				const head = cells(line);
				const rows = [];

				i += 2;

				while (i < lines.length && /\|/.test(lines[i]) && lines[i].trim()) {
					rows.push(cells(lines[i]));
					i++;
				}

				html.push(
					'<table><thead><tr>'
					+ head.map((cell) => '<th>' + inline(cell) + '</th>').join('')
					+ '</tr></thead><tbody>'
					+ rows.map((row) => '<tr>' + row.map((cell) => '<td>' + inline(cell) + '</td>').join('') + '</tr>').join('')
					+ '</tbody></table>'
				);

				continue;
			}

			// A line of rules
			if (/^\s*(?:[-*_]\s*){3,}$/.test(line)) {
				html.push('<hr>');
				i++;
				continue;
			}

			// A quote
			if (/^\s*>/.test(line)) {

				const quote = [];

				while (i < lines.length && /^\s*>/.test(lines[i])) {
					quote.push(lines[i].replace(/^\s*>\s?/, ''));
					i++;
				}

				html.push('<blockquote>' + blocks(quote).join('') + '</blockquote>');

				continue;
			}

			// A list
			if (listItem(line)) {

				const items = [];

				while (i < lines.length) {

					const item = listItem(lines[i]);

					if (item) {
						items.push(item);
						i++;
						continue;
					}

					// A line that belongs to the item above it
					const last = items[items.length - 1];

					if (last && /^\s{2,}\S/.test(lines[i]) && !startsBlock(lines[i])) {
						last.text += '\n' + lines[i].trim();
						i++;
						continue;
					}

					break;
				}

				html.push(listHtml(items));

				continue;
			}

			// A paragraph
			const paragraph = [];

			while (i < lines.length && lines[i].trim() && !startsBlock(lines[i])) {
				paragraph.push(lines[i]);
				i++;
			}

			if (paragraph.length) {
				html.push('<p>' + inline(paragraph.join('\n')).replace(/\n/g, '<br>') + '</p>');
			} else {
				i++;
			}
		}

		return html;
	};

	return (text) => {

		if (!text) return '';

		const lines = String(text).replace(/\r\n?/g, '\n').split('\n');

		return blocks(lines).join('');
	};

})();


waitFor('jQuery', ($) => {

	// CSRF token for AJAX requests
	$.ajaxPrefilter(function(options, originalOptions, jqXHR) {
		if (!/^(GET|HEAD|OPTIONS)$/i.test(options.type) && window._env && window._env.csrf_token) {
			jqXHR.setRequestHeader('X-CSRF-Token', window._env.csrf_token);
		}
	});

});

waitFor('jQuery', ($) => {

	$.fn.categoryPicker = function(config){
		this.each(function() {

			let xhr = null;
			const cfg = config;

			const $self = $(this);

			$self.find('.dropdown input[type="search"]').on({

				'focus': function(e) {
					$self.find('.dropdown').addClass('open');
				},

				'input': function(e) {
						let $dropdownMenu = $self.find('.dropdown-content');

						$dropdownMenu.html('');

						if (xhr) {
							xhr.abort();
						}

						if ($(this).val() == '') {

							$.getJSON(cfg.link, function(result) {

								$dropdownMenu.html(
									'<h3 style="margin-top: 0;">'+ result.name +'</h3>'
								);

								$.each(result.subcategories, function(i, category) {
									$dropdownMenu.append([
										'<div class="category flex" style="align-items: center;" data-id="'+ category.id + '" data-name="'+ category.path.join(' &gt; ') + '">',
										'\t' + cfg.icons.folder + '<a href="#" data-link="'+ cfg.link +'?parent_id='+ category.id +'" style="flex-grow: 1;">'+ category.name +'</a>',
										'\t<button name="add" class="btn btn-default btn-sm" type="button">'+ cfg.translations.add +'</button>',
										'</div>',
									].join('\n'));
								});
							});

							return;
						}

						xhr = $.ajax({
							type: 'get',
							async: true,
							cache: true,
							url: cfg.link + '&query=' + $(this).val(),
							dataType: 'json',

							beforeSend: function(jqXHR) {
								jqXHR.overrideMimeType('text/html;charset=' + $('html meta[charset]').attr('charset'));
							},

							error: function(jqXHR, textStatus, errorThrown) {
								if (errorThrown == 'abort') return;
								alert(errorThrown);
							},

							success: function(result) {

								if (!result.subcategories?.length) {
									$dropdownMenu.html(
										'<div class="text-center no-results"><em>:(</em></div>'
										);
										return;
									}

									$dropdownMenu.html(
										'<h3 style="margin-top: 0;">'+ cfg.translations.search_results +'</h3>'
									);

									$.each(result.subcategories, function(i, category) {
										$dropdownMenu.append([
											'<div class="category flex" style="align-items: center;" data-id="'+ category.id + '" data-name="'+ category.path.join(' &gt; ') + '">',
											'\t' + cfg.icons.folder + '<a href="#" data-link="'+ cfg.link +'?parent_id='+ category.id +'" style="flex-grow: 1;">'+ category.name +'</a>',
											'\t<button name="add" class="btn btn-default btn-sm" type="button">'+ cfg.translations.add +'</button>',
											'</div>',
										].join('\n'));
									});
								},
							});
						}
			});

			$self.on('click', '.dropdown-content a', function(e) {
				e.preventDefault();

				let $dropdownMenu = $(this).closest('.dropdown-content');

				$.getJSON($(this).data('link'), function(result) {

						$dropdownMenu.html(
							'<h3 style="margin-top: 0;">'+ result.name +'</h3>'
						);

						if (result.parent) {
							$dropdownMenu.append([
								'<div class="flex" style="align-items: center;" data-id="'+ result.parent.id +'" data-name="'+ result.parent.name +'">',
								'\t' + cfg.icons.back + '<a href="#" data-link="'+ cfg.link +'?parent_id='+ result.parent.id +'" style="flex-grow: 1;">'+ result.parent.name +'</a>',
								'</div>',
							].join('\n'));
						}

						$.each(result.subcategories, function(i, category) {
							$dropdownMenu.append([
								'<div class="category flex" style="align-items: center;" data-id="'+ category.id +'" data-name="'+ category.path.join(' &gt; ') +'">',
								'\t' + cfg.icons.folder +' <a href="#" data-link="'+ cfg.link +'?parent_id='+ category.id +'" style="flex-grow: 1;">'+ category.name +'</a>',
								'\t<button name="add" class="btn btn-default btn-sm" type="button">'+ cfg.translations.add +'</button>',
								'</div>',
							].join('\n'));
						});
				});
			});

			$self.on('click', '.dropdown-content button[name="add"]', function(e) {
				e.preventDefault();

				let category = $(this).closest('.category').data(),
					abort = false;

				$self.find('input[name="'+ cfg.inputName +'"]').each(function() {
					if ($(this).val() == category.id) {
						abort = true;
						return;
					}
				});

				if (abort) return;

				let inputField = $('<input>', {
					type: 'hidden',
					name: cfg.inputName,
					value: category.id,
					"data-name": category.name
				})[0].outerHTML;

				$self.find('ul').append([
					'<li class="list-item flex">',
					'	<div style="flex-grow: 1;">',
					'		'+ inputField,
					'		'+ cfg.icons.folder +' '+ category.name,
					'	</div>',
					'	<button name="remove" class="btn btn-default btn-sm" type="button">',
					'		'+ cfg.translations.remove,
					'	</button>',
					'</li>',
				].join('\n'));

				$self.trigger('change');

				$('.dropdown.open').removeClass('open');

				return false;
			});

			$self.on('click', 'button[name="remove"]', function(e) {
				$(this).closest('li').remove();
				$self.trigger('change');
			});

			$('body').on('mousedown', function(e) {
				if ($('.dropdown.open').has(e.target).length === 0) {
					$('.dropdown.open').removeClass('open');
				}
			});

			$(this).find('input[type="search"]').trigger('input');
		});
	};

});


/*
	Dependency-free SVG charts

	A small, self-contained chart renderer. No charting library, no jQuery —
	just SVG and the browser's own APIs.

	Usage:
		new Chart('#chart-sales', {
			type: 'bar',
			labels: ['Jan', 'Feb', 'Mar'],
			series: [
				{name: '2025', data: [10, 20, 15]},
				{name: '2026', data: [12, 18, 25]}
			]
		});

	Types:
		'bar'  Grouped bars, optionally stacked
		'line' Smooth lines, optionally with an area fill and points

	Colours are given as CSS custom property names ('--chart-series-1') so
	they follow the theme, including dark mode. Plain colours ('#ff0000')
	are accepted too.
*/

(function() {
	'use strict';

	const SVG_NS = 'http://www.w3.org/2000/svg';

	const DEFAULTS = {
		type: 'bar',
		labels: [],
		series: [],
		height: 0,
		padding: {top: 16, right: 16, bottom: 26, left: 54},
		axisX: {show: true, format: null},
		axisY: {show: true, format: null, ticks: 5},
		legend: false,
		tooltip: true,
		colors: ['--chart-series-1', '--chart-series-2', '--chart-series-3', '--chart-series-4', '--chart-series-5'],
		barGap: 4,
		barRadius: 3,
		lineWidth: 2,
		pointRadius: 3,
		showPoints: true,
		labelStepThreshold: 38,
		smooth: true,
		area: false,
		dashed: false,
		animate: true
	};

	let uid = 0;

	// Create an SVG element
	function svgNode(tag, attributes, parent) {
		const node = document.createElementNS(SVG_NS, tag);
		for (const name in attributes) node.setAttribute(name, attributes[name]);
		if (parent) parent.appendChild(node);
		return node;
	}

	// Create an HTML element
	function htmlNode(tag, className, parent) {
		const node = document.createElement(tag);
		if (className) node.className = className;
		if (parent) parent.appendChild(node);
		return node;
	}

	// Round a number to a readable step (1, 2, 5 or 10 times a power of ten)
	function niceNumber(value) {
		if (value <= 0) return 1;
		const exponent = Math.floor(Math.log10(value));
		const fraction = value / Math.pow(10, exponent);
		let nice;
		if (fraction < 1.5) nice = 1;
		else if (fraction < 3) nice = 2;
		else if (fraction < 7) nice = 5;
		else nice = 10;
		return nice * Math.pow(10, exponent);
	}

	// Build an axis scale with rounded tick values
	function niceScale(min, max, count) {
		if (min === max) max = min + 1;
		const step = niceNumber((max - min) / Math.max(1, count - 1));
		const from = Math.floor(min / step) * step;
		const to = Math.ceil(max / step) * step;
		const ticks = [];
		for (let value = from; value <= to + step / 2; value += step) ticks.push(value);
		return {min: from, max: to, ticks: ticks};
	}

	// Smooth curve through every point, without overshooting the data
	function smoothPath(points) {
		const count = points.length;
		if (count < 2) return '';
		if (count === 2) return 'M ' + points[0].x + ' ' + points[0].y + ' L ' + points[1].x + ' ' + points[1].y;

		// Secant slopes between the points
		const dx = [];
		const slope = [];
		for (let i = 0; i < count - 1; i++) {
			dx[i] = points[i + 1].x - points[i].x;
			slope[i] = dx[i] ? (points[i + 1].y - points[i].y) / dx[i] : 0;
		}

		// Tangents, flattened where the data turns
		const tangent = new Array(count);
		tangent[0] = slope[0];
		tangent[count - 1] = slope[count - 2];
		for (let i = 1; i < count - 1; i++) {
			tangent[i] = (slope[i - 1] * slope[i] <= 0) ? 0 : (slope[i - 1] + slope[i]) / 2;
		}

		// Limit the tangents to keep the curve monotonic
		for (let i = 0; i < count - 1; i++) {
			if (slope[i] === 0) {
				tangent[i] = 0;
				tangent[i + 1] = 0;
				continue;
			}
			const alpha = tangent[i] / slope[i];
			const beta = tangent[i + 1] / slope[i];
			const norm = alpha * alpha + beta * beta;
			if (norm > 9) {
				const tau = 3 / Math.sqrt(norm);
				tangent[i] = tau * alpha * slope[i];
				tangent[i + 1] = tau * beta * slope[i];
			}
		}

		let path = 'M ' + points[0].x + ' ' + points[0].y;
		for (let i = 0; i < count - 1; i++) {
			const third = dx[i] / 3;
			path += ' C ' + (points[i].x + third) + ' ' + (points[i].y + tangent[i] * third)
				+ ', ' + (points[i + 1].x - third) + ' ' + (points[i + 1].y - tangent[i + 1] * third)
				+ ', ' + points[i + 1].x + ' ' + points[i + 1].y;
		}
		return path;
	}

	class Chart {

		constructor(target, options = {}) {

			this.el = typeof target === 'string' ? document.querySelector(target) : target;
			if (!this.el) throw new Error('Chart: no target element');

			this.options = Object.assign({}, DEFAULTS, options);
			this.options.padding = Object.assign({}, DEFAULTS.padding, options.padding);
			this.options.axisX = Object.assign({}, DEFAULTS.axisX, options.axisX);
			this.options.axisY = Object.assign({}, DEFAULTS.axisY, options.axisY);
			this.series = this.normalizeSeries(this.options.series);

			this.el.classList.add('chart');
			if (this.options.animate) this.el.classList.add('chart-animated');

			this.legendHeight = 0;
			this.render();
			this.observe();
		}

		// Accept plain arrays as well as objects with a name
		normalizeSeries(series) {
			return series.map((item) => {
				if (Array.isArray(item)) return {name: '', data: item};
				return {name: item.name || '', data: item.data || [], color: item.color || null, gradient: item.gradient || null};
			});
		}

		// A colour, either a plain value or a custom property name
		cssColor(color) {
			return color.startsWith('--') ? 'var(' + color + ')' : color;
		}

		// The colour of a series, as a CSS value
		colorValue(index) {
			const color = this.series[index].color || this.options.colors[index % this.options.colors.length];
			return this.cssColor(color);
		}

		// The value of a data point, formatted for display
		formatValue(value) {
			if (this.options.axisY.format) return this.options.axisY.format(value);
			return new Intl.NumberFormat().format(value);
		}

		render() {

			const {padding, labels} = this.options;

			this.el.replaceChildren();

			// Legend sits above the canvas and takes up its own space
			if (this.options.legend) this.buildLegend();

			this.svg = svgNode('svg', {'class': 'chart-canvas'}, this.el);

			const width = this.el.clientWidth || 300;
			const height = Math.max(60, (this.el.clientHeight || this.options.height || 200) - this.legendHeight);

			this.width = width;
			this.height = height;

			this.svg.setAttribute('width', width);
			this.svg.setAttribute('height', height);
			this.svg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);

			this.plot = {
				x: padding.left,
				y: padding.top,
				width: Math.max(10, width - padding.left - padding.right),
				height: Math.max(10, height - padding.top - padding.bottom)
			};

			this.scale = this.buildScale();

			this.defs = svgNode('defs', {}, this.svg);
			this.grid = svgNode('g', {'class': 'chart-grid'}, this.svg);
			this.axis = svgNode('g', {'class': 'chart-axis'}, this.svg);
			this.data = svgNode('g', {'class': 'chart-data'}, this.svg);
			this.overlay = svgNode('g', {'class': 'chart-overlay'}, this.svg);

			this.guide = null;
			this.hoverPoints = null;
			this.tooltip = null;

			this.drawGrid();
			this.drawAxes();

			if (this.options.type === 'line') {
				this.drawLines();
			} else {
				this.drawBars();
			}

			if (this.options.tooltip) this.setupTooltip();
		}

		// The value range of the data, rounded to readable tick values
		buildScale() {
			let min = 0;
			let max = 0;
			this.series.forEach((series) => {
				series.data.forEach((value) => {
					const number = Number(value) || 0;
					if (number < min) min = number;
					if (number > max) max = number;
				});
			});
			const scale = niceScale(min, max, this.options.axisY.ticks);
			if (scale.max < max) scale.max = max;
			return scale;
		}

		// Horizontal position of a data point
		x(index) {
			const count = Math.max(1, this.options.labels.length);
			return this.plot.x + (index + 0.5) * (this.plot.width / count);
		}

		// Vertical position of a value
		y(value) {
			const range = this.scale.max - this.scale.min || 1;
			const ratio = (value - this.scale.min) / range;
			return this.plot.y + this.plot.height - ratio * this.plot.height;
		}

		// Show every n:th label when they do not fit
		labelStep() {
			const count = Math.max(1, this.options.labels.length);
			const band = this.plot.width / count;
			return Math.max(1, Math.ceil(this.options.labelStepThreshold / band));
		}

		drawGrid() {
			this.scale.ticks.forEach((value) => {
				const y = this.y(value);
				svgNode('line', {
					'class': 'chart-grid-line',
					'shape-rendering': 'crispEdges',
					x1: this.plot.x,
					y1: y,
					x2: this.plot.x + this.plot.width,
					y2: y
				}, this.grid);
			});
		}

		drawAxes() {
			const {axisX, axisY, labels} = this.options;

			if (axisY.show) {
				this.scale.ticks.forEach((value) => {
					const text = svgNode('text', {
						'class': 'chart-axis-label chart-axis-label-y',
						x: this.plot.x - 8,
						y: this.y(value) + 4,
						'text-anchor': 'end'
					}, this.axis);
					text.textContent = this.formatValue(value);
				});
			}

			if (!axisX.show || !labels.length) return;

			const step = this.labelStep();
			labels.forEach((label, index) => {
				if (index % step) return;
				const text = svgNode('text', {
					'class': 'chart-axis-label chart-axis-label-x',
					x: this.x(index),
					y: this.plot.y + this.plot.height + 18,
					'text-anchor': 'middle'
				}, this.axis);
				text.textContent = axisX.format ? axisX.format(label) : label;
			});
		}

		// A vertical gradient fading the colour out towards the bottom
		gradient(index, opacity) {
			const id = 'chart-gradient-' + (++uid);
			const gradient = svgNode('linearGradient', {id: id, x1: 0, y1: 0, x2: 0, y2: 1}, this.defs);
			const custom = this.series[index].gradient;
			const stops = custom || [this.colorValue(index), this.colorValue(index)];
			svgNode('stop', {
				offset: 0,
				style: 'stop-color: ' + this.cssColor(stops[0]) + '; stop-opacity: ' + (custom ? 1 : opacity)
			}, gradient);
			svgNode('stop', {
				offset: 1,
				style: 'stop-color: ' + this.cssColor(stops[1]) + '; stop-opacity: ' + (custom ? 0.55 : opacity * 0.45)
			}, gradient);
			return 'url(#' + id + ')';
		}

		drawBars() {
			const {labels, barGap, barRadius} = this.options;
			const count = labels.length;
			if (!count) return;

			const band = this.plot.width / count;
			const groupWidth = Math.min(band * 0.76, band - 4);
			const barWidth = Math.max(2, (groupWidth - barGap * (this.series.length - 1)) / this.series.length);
			const base = this.y(Math.max(0, this.scale.min));

			this.series.forEach((series, seriesIndex) => {
				const group = svgNode('g', {'class': 'chart-series'}, this.data);
				const fill = this.gradient(seriesIndex, 1);

				series.data.forEach((value, index) => {
					const number = Number(value) || 0;
					const y = this.y(number);
					const bar = svgNode('rect', {
						'class': 'chart-bar',
						x: this.x(index) - groupWidth / 2 + seriesIndex * (barWidth + barGap),
						y: y,
						width: barWidth,
						height: Math.max(1, base - y),
						rx: Math.min(barRadius, barWidth / 2),
						style: 'fill: ' + fill + '; animation-delay: ' + (index * 18) + 'ms'
					}, group);
					bar.dataset.index = index;
					bar.dataset.series = seriesIndex;
				});
			});
		}

		drawLines() {
			const {labels, lineWidth, pointRadius} = this.options;
			const count = labels.length;
			if (!count) return;

			const base = this.y(Math.max(0, this.scale.min));

			this.series.forEach((series, seriesIndex) => {
				const points = series.data.map((value, index) => ({
					x: this.x(index),
					y: this.y(Number(value) || 0)
				}));

				const path = smoothPath(points);

				if (this.options.area) {
					const area = path
						+ ' L ' + points[points.length - 1].x + ' ' + base
						+ ' L ' + points[0].x + ' ' + base + ' Z';
					svgNode('path', {
						'class': 'chart-area',
						d: area,
						style: 'fill: ' + this.gradient(seriesIndex, 0.35)
					}, this.data);
				}

				const attributes = {
					'class': 'chart-line' + (this.options.dashed ? ' chart-line-dashed' : ''),
					d: path,
					style: 'stroke: ' + this.colorValue(seriesIndex) + '; stroke-width: ' + lineWidth
				};
				if (!this.options.dashed) attributes.pathLength = 1;
				svgNode('path', attributes, this.data);

				if (this.options.showPoints) {
					points.forEach((point, index) => {
						svgNode('circle', {
							'class': 'chart-point',
							cx: point.x,
							cy: point.y,
							r: pointRadius,
							style: 'fill: ' + this.colorValue(seriesIndex)
								+ '; stroke: var(--chart-point-border); animation-delay: ' + (400 + index * 40) + 'ms'
						}, this.data);
					});
				}
			});
		}

		buildLegend() {
			const legend = htmlNode('div', 'chart-legend', this.el);
			this.series.forEach((series, index) => {
				const item = htmlNode('span', 'chart-legend-item', legend);
				const swatch = htmlNode('span', 'chart-legend-swatch', item);
				swatch.style.background = this.colorValue(index);
				const label = htmlNode('span', 'chart-legend-label', item);
				label.textContent = series.name;
			});
			this.legendHeight = legend.offsetHeight;
			return legend;
		}

		setupTooltip() {

			this.tooltip = htmlNode('div', 'chart-tooltip', this.el);

			this.svg.addEventListener('mousemove', (event) => this.showTooltip(event));
			this.svg.addEventListener('mouseleave', () => this.hideTooltip());
		}

		showTooltip(event) {
			const count = this.options.labels.length;
			if (!count) return;

			const box = this.svg.getBoundingClientRect();
			const band = this.plot.width / count;
			let index = Math.floor((event.clientX - box.left - this.plot.x) / band);
			index = Math.max(0, Math.min(count - 1, index));

			// Vertical guide marking the hovered position
			if (!this.guide) this.guide = svgNode('line', {'class': 'chart-guide'}, this.overlay);
			this.guide.setAttribute('x1', this.x(index));
			this.guide.setAttribute('x2', this.x(index));
			this.guide.setAttribute('y1', this.plot.y);
			this.guide.setAttribute('y2', this.plot.y + this.plot.height);
			this.guide.setAttribute('stroke-opacity', 1);

			if (this.options.type === 'line' && !this.options.showPoints) {
				if (!this.hoverPoints) {
					this.hoverPoints = this.series.map((series, seriesIndex) => svgNode('circle', {
						'class': 'chart-hover-point',
						r: this.options.pointRadius + 1,
						style: 'fill: ' + this.colorValue(seriesIndex)
					}, this.overlay));
				}
				this.hoverPoints.forEach((point, seriesIndex) => {
					point.setAttribute('cx', this.x(index));
					point.setAttribute('cy', this.y(Number(this.series[seriesIndex].data[index]) || 0));
					point.style.opacity = 1;
				});
			}

			this.tooltip.replaceChildren();
			const title = htmlNode('div', 'chart-tooltip-title', this.tooltip);
			title.textContent = this.options.labels[index] || '';

			this.series.forEach((series, seriesIndex) => {
				const row = htmlNode('div', 'chart-tooltip-row', this.tooltip);
				const swatch = htmlNode('span', 'chart-tooltip-swatch', row);
				swatch.style.background = this.colorValue(seriesIndex);
				const label = htmlNode('span', 'chart-tooltip-label', row);
				label.textContent = series.name;
				const value = htmlNode('span', 'chart-tooltip-value', row);
				value.textContent = this.formatValue(Number(series.data[index]) || 0);
			});

			this.tooltip.classList.add('chart-tooltip-visible');

			// Keep the tooltip inside the chart
			const left = this.x(index);
			this.tooltip.classList.toggle('chart-tooltip-left', left + 150 > this.width);
			this.tooltip.style.left = left + 'px';
			this.tooltip.style.top = (this.legendHeight + this.plot.y) + 'px';
		}

		hideTooltip() {
			if (this.tooltip) this.tooltip.classList.remove('chart-tooltip-visible');
			if (this.guide) this.guide.setAttribute('stroke-opacity', 0);
			if (this.hoverPoints) this.hoverPoints.forEach((point) => point.style.opacity = 0);
		}

		// Redraw when the container is resized
		observe() {
			if (!window.ResizeObserver) return;
			let frame = 0;
			this.observer = new ResizeObserver(() => {
				if (frame) return;
				frame = requestAnimationFrame(() => {
					frame = 0;
					if (this.el.clientWidth === this.width) return;
					this.render();
				});
			});
			this.observer.observe(this.el);
		}

	}

	window.Chart = Chart;

})();


waitFor('jQuery', ($) => {

	const config = (window._env && window._env.backend && window._env.backend.copy) || {};

	// The async clipboard needs a secure context, execCommand covers plain http
	function copyText(text) {

		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text).catch(() => fallbackCopy(text));
		}

		return fallbackCopy(text);
	}

	function fallbackCopy(text) {

		return new Promise((resolve, reject) => {

			const field = $('<textarea>').val(text)
				.css({position: 'fixed', top: '-9999px', left: 0, opacity: 0}).appendTo('body');

			field[0].select();
			field[0].setSelectionRange(0, text.length);

			const copied = document.execCommand('copy');

			field.remove();

			copied ? resolve() : reject(new Error('Copy failed'));
		});
	}

	function addNotice(text) {

		// The server only renders the container when a notice is queued, so build it when missing
		let $container = $('.notices-floating');

		if (!$container.length) {
			$container = $('<div class="notices notices-floating" role="status" aria-live="polite"></div>').prependTo('#content');
		}

		$container.append(
			$('<div class="notice notice-default"></div>')
				.append($('<button type="button" class="close" data-dismiss="notice"></button>')
					.attr('aria-label', config.close || 'Close')
					.append($('<i class="icon icon-times" aria-hidden="true"></i>')))
				.append(' ' + (config.info_icon || '') + ' ')
				.append($('<span></span>').text(text))
		);
	}

	// Delegated so buttons rendered after page load are handled too
	$('body').on('click', '[data-copy-target]', function() {

		const $button = $(this);
		const target = document.getElementById($button.data('copy-target'));

		if (!target) return;

		copyText(target.innerText || target.textContent).then(() => {
			const label = $button.html();
			$button.html('<i class="icon icon-check"></i> ' + (config.copied || 'Copied'));
			setTimeout(() => $button.html(label), 2000);
		}).catch((error) => {
			console.warn('Copy to clipboard failed', error);
			addNotice(config.failed || 'The text could not be copied, copy it manually instead.');
		});
	});

});


waitFor('jQuery', ($) => {

	// The feedback hub of the admin panel. The feature requests are filed on
	// the LiteCart website, where the developers of the platform read them.

	const hubContentSelector = '.feedback-hub-content';

	// Reloads the hub with another view, e.g. the list of the community
	// feedback. The content of the hub is replaced with the content of the
	// page that is fetched.
	const reloadHub = ($hub, url) => {

		const $container = $('<div>');

		$container.load(url + ' ' + hubContentSelector, function() {
			$hub.html($container.html());
		});
	};

	// Waits for a frame that is decoded after the given time, as the capture
	// of the screen only shows a new frame when the screen changes.
	const waitForFreshFrame = (video, previousTime) => new Promise((resolve) => {

		const started = Date.now();

		const check = () => {
			if (video.currentTime > previousTime) return resolve();
			if (Date.now() - started > 3000) return resolve();
			requestAnimationFrame(check);
		};

		check();
	});

	// Captures the screen and returns the canvas holding the captured frame.
	// The browser asks the user which part of the screen to share, so the
	// capture is only possible in a secure context.
	const captureScreen = async () => {

		if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
			throw new Error('Screen capture is not available in this browser or over an unsecure connection.');
		}

		const stream = await navigator.mediaDevices.getDisplayMedia({
			video: {displaySurface: 'browser'},
			preferCurrentTab: true,
			audio: false,
		});

		// The video has to be part of the document, as some browsers do not
		// decode the frames of a video that is not rendered
		const video = document.createElement('video');
		video.srcObject = stream;
		video.muted = true;
		video.setAttribute('style', 'position: fixed; left: -9999px; top: 0;');
		document.body.appendChild(video);

		try {

			await video.play();

			// Wait for the video to hold a frame to capture
			if (!video.videoWidth) {
				await new Promise((resolve) => video.addEventListener('loadeddata', resolve, {once: true}));
			}

			// The modal covers the screen, so it is hidden while the frame is
			// captured, to show the admin panel behind it
			const timeBefore = video.currentTime;
			const $liteboxes = $('.litebox');
			$liteboxes.css('visibility', 'hidden');

			await waitForFreshFrame(video, timeBefore);
			await new Promise((resolve) => setTimeout(resolve, 150));

			const canvas = document.createElement('canvas');
			canvas.width = video.videoWidth;
			canvas.height = video.videoHeight;
			canvas.getContext('2d').drawImage(video, 0, 0);

			$liteboxes.css('visibility', '');

			return canvas;

		} finally {
			$('.litebox').css('visibility', '');
			video.remove();
			stream.getTracks().forEach((track) => track.stop());
		}
	};

	// Cuts the part of the captured frame that the user has selected. The
	// selection is made in the pixels of the screen, the frame is scaled to
	// fit the modal.
	const cropCanvas = (source, selection) => {

		const scaleX = source.width / source.clientWidth;
		const scaleY = source.height / source.clientHeight;

		const canvas = document.createElement('canvas');
		canvas.width = Math.round(selection.width * scaleX);
		canvas.height = Math.round(selection.height * scaleY);

		canvas.getContext('2d').drawImage(
			source,
			selection.x * scaleX,
			selection.y * scaleY,
			canvas.width,
			canvas.height,
			0,
			0,
			canvas.width,
			canvas.height
		);

		return canvas.toDataURL('image/png');
	};

	// Shows the captured frame and lets the user select the part of it that
	// is sent along with the feedback.
	const showCapture = ($capture, source) => {

		const $canvas = $capture.find('canvas');
		const $selection = $capture.find('.feedback-capture-selection');
		const $result = $capture.find('.feedback-capture-result');
		const $image = $capture.find('input[name="image"]');

		$canvas[0].width = source.width;
		$canvas[0].height = source.height;
		$canvas[0].getContext('2d').drawImage(source, 0, 0);

		$capture.find('.feedback-capture-preview').show();
		$selection.hide();

		// The whole screenshot is sent when no part of it is selected
		$image.val(source.toDataURL('image/png'));
		$result.hide().find('img').attr('src', '');

		let start = null;

		$canvas.on('mousedown', function(e) {

			e.preventDefault();

			const offset = $canvas.offset();

			start = {
				x: e.pageX - offset.left,
				y: e.pageY - offset.top,
			};

		});

		$canvas.on('mousemove', function(e) {

			if (!start) return;

			const offset = $canvas.offset();

			const x = Math.min(Math.max(e.pageX - offset.left, 0), $canvas[0].clientWidth);
			const y = Math.min(Math.max(e.pageY - offset.top, 0), $canvas[0].clientHeight);

			const selection = {
				x: Math.min(start.x, x),
				y: Math.min(start.y, y),
				width: Math.abs(x - start.x),
				height: Math.abs(y - start.y),
			};

			$selection.css({
				display: 'block',
				left: selection.x +'px',
				top: selection.y +'px',
				width: selection.width +'px',
				height: selection.height +'px',
			});

		});

		$canvas.on('mouseup', function(e) {

			if (!start) return;

			const offset = $canvas.offset();

			const x = Math.min(Math.max(e.pageX - offset.left, 0), $canvas[0].clientWidth);
			const y = Math.min(Math.max(e.pageY - offset.top, 0), $canvas[0].clientHeight);

			const selection = {
				x: Math.min(start.x, x),
				y: Math.min(start.y, y),
				width: Math.abs(x - start.x),
				height: Math.abs(y - start.y),
			};

			start = null;

			// A click without a drag keeps the whole screenshot
			if (selection.width < 5 || selection.height < 5) return;

			const cropped = cropCanvas(source, selection);

			$image.val(cropped);
			$result.show().find('img').attr('src', cropped);

		});

	};

	// The links of the hub are followed with an AJAX request when the hub is
	// shown in a modal, as the modal does not navigate away
	$(document).on('click', '.feedback-hub-nav a', function(e) {

		const $hub = $(this).closest('.feedback-hub-content');

		if (!$hub.closest('.litebox').length) return;

		e.preventDefault();

		reloadHub($hub, $(this).attr('href'));

	});

	// Captures the screen
	$(document).on('click', '#feedback-hub button[name="capture"]', async function(e) {

		e.preventDefault();

		const $capture = $(this).closest('.feedback-capture');

		try {

			const source = await captureScreen();

			showCapture($capture, source);

		} catch (error) {
			alert(error.message);
		}

	});

	// Removes the captured screenshot
	$(document).on('click', '#feedback-hub button[name="remove_capture"]', function(e) {

		e.preventDefault();

		const $capture = $(this).closest('.feedback-capture');

		$capture.find('input[name="image"]').val('');
		$capture.find('.feedback-capture-preview').hide();
		$capture.find('.feedback-capture-result').hide().find('img').attr('src', '');
		$capture.find('.feedback-capture-selection').hide();

	});

	// Sends the feedback
	$(document).on('submit', '#feedback-hub form.feedback-form', function(e) {

		e.preventDefault();

		const $form = $(this);
		const $notice = $form.find('.feedback-form-notice');
		const $hub = $form.closest('.feedback-hub-content');

		$notice.html('');
		$form.find('button[type="submit"]').prop('disabled', true);

		$.ajax({
			url: $form.data('endpoint'),
			method: 'POST',
			contentType: 'application/json',
			dataType: 'json',
			data: JSON.stringify({
				subject: $form.find('[name="subject"]').val(),
				description: $form.find('[name="description"]').val(),
				category_id: $form.find('[name="category_id"]').val(),
				image: $form.find('[name="image"]').val(),
			}),
		}).done(function(response) {

			if (response.status != 'ok') {
				$notice.html($('<div class="notice notice-error"></div>').text(response.error || 'The feedback could not be sent.'));
				$form.find('button[type="submit"]').prop('disabled', false);
				return;
			}

			$form.find('button[type="submit"]').prop('disabled', false);

			// The feedback is filed, the requests of the user are shown
			reloadHub($hub, $hub.data('base-url') +'?view=mine');

		}).fail(function(xhr) {

			const message = (xhr.responseJSON && xhr.responseJSON.error) || 'The feedback could not be sent.';

			$notice.html($('<div class="notice notice-error"></div>').text(message));
			$form.find('button[type="submit"]').prop('disabled', false);

		});

	});

});


waitFor('jQuery', function($) {

	// jQuery plugin: $.git(config) — initializes the git admin app on #git-manager containers.
	$.git = function(config) {
		config = config || {};
		const $container = $(config.container || '#git-manager');
		$container.each(function() {
			const $root = $(this);
			if (!$root.data('git-manager')) {
				$root.data('git-manager', new GitApp($root, config));
			}
		});
		return $container;
	};

	// ===== Module-private helpers (no instance state) =====

	const STATUS_META = {
		'M': { label: 'M', cls: 's-modified',    title: 'Modified',    pri: 2 },
		'A': { label: 'A', cls: 's-added',       title: 'Added',       pri: 3 },
		'D': { label: 'D', cls: 's-deleted',     title: 'Deleted',     pri: 1 },
		'R': { label: 'R', cls: 's-renamed',     title: 'Renamed',     pri: 4 },
		'C': { label: 'C', cls: 's-renamed',     title: 'Copied',      pri: 4 },
		'U': { label: 'U', cls: 's-conflicted',  title: 'Conflicted',  pri: 0 },
		'?': { label: '?', cls: 's-untracked',   title: 'Untracked',   pri: 6 },
		'!': { label: '!', cls: 's-untracked',   title: 'Ignored',     pri: 7 },
	};

	function statusMeta(x, y) {
		if (x === '?' && y === '?') return STATUS_META['?'];
		if (x === '!' && y === '!') return STATUS_META['!'];
		if (x === 'U' || y === 'U') return STATUS_META['U'];
		return STATUS_META[x] || STATUS_META[y] || { label: x || y || '?', cls: 's-untracked', title: x || y, pri: 99 };
	}

	function escapeHtml(s) {
		return String(s)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function cssEscape(s) {
		if (window.CSS && CSS.escape) return CSS.escape(s);
		return String(s).replace(/["\\]/g, '\\$&');
	}

	function fallbackCopy(text) {
		const $ta = $('<textarea></textarea>')
			.css({ position: 'fixed', left: '-9999px' })
			.val(text)
			.appendTo('body');
		$ta[0].select();
		try { document.execCommand('copy'); } catch (e) {}
		$ta.remove();
	}

	function parseDiff(diffText) {
		const hunks = [];
		const lines = diffText.split(/\r?\n/);
		let current = null;
		let oldLine = 0;
		let newLine = 0;

		for (let i = 0; i < lines.length; i++) {
			const line = lines[i];

			if (line.startsWith('diff --git ') || line.startsWith('new file') || line.startsWith('deleted file') || line.startsWith('---') || line.startsWith('+++')) {
				continue;
			}

			if (line.startsWith('@@')) {
				if (current) hunks.push(current);
				const m = line.match(/@@ -(\d+)(?:,\d+)? \+(\d+)(?:,\d+)? @@/);
				current = {
					header: line,
					oldStart: m ? parseInt(m[1], 10) : 0,
					oldCount: m && m[2] ? parseInt(m[2], 10) : 1,
					newStart: m ? parseInt(m[3], 10) : 0,
					newCount: m && m[4] ? parseInt(m[4], 10) : 1,
					lines: [],
				};
				oldLine = m ? parseInt(m[1], 10) : 0;
				newLine = m ? parseInt(m[3], 10) : 0;
				continue;
			}

			if (line.startsWith('\\ No newline')) continue;
			if (!current) continue;

			if (line.startsWith('+')) {
				current.lines.push({ type: 'add', text: line.substring(1), oldLine: null, newLine: newLine });
				newLine++;
				continue;
			}
			if (line.startsWith('-')) {
				current.lines.push({ type: 'del', text: line.substring(1), oldLine: oldLine, newLine: null });
				oldLine++;
				continue;
			}
			if (line.startsWith(' ')) {
				current.lines.push({ type: 'ctx', text: line.substring(1), oldLine: oldLine, newLine: newLine });
				oldLine++;
				newLine++;
			}
		}
		if (current) hunks.push(current);
		return hunks;
	}

	function sortFiles(files) {
		return files.toSorted(function(a, b) {
			const ma = statusMeta(a.x, b.y ? b.y : a.x);
			const mb = statusMeta(b.x, b.y);
			if (ma.pri !== mb.pri) return ma.pri - mb.pri;
			return a.path.localeCompare(b.path);
		});
	}

	// ===== GitApp instance =====

	function GitApp($root, config) {
		this.$root = $root;
		this.config = config;
		this.baseUrl = config.baseUrl || '';
		this.i18n = config.i18n || {};

		// Selection set used for both diff viewing and bulk actions.
		this.selectedFiles = new Map();
		// Per-file map of selected +/- lines for partial-line staging.
		this.lineSelections = new Map();
		// Last plain-clicked file row — anchor for shift-range file-list selection.
		this.anchor = null;
		// Last plain-clicked line in any diff table — anchor for shift-range.
		this.lineAnchor = null;
		this.stagedSet = new Set();
		this.unstagedSet = new Set();
		// Cache of untracked-flag so placeholder can show right action buttons before diff loads.
		this.fileStateCache = new Map();
		this.$contextMenu = null;
		// Per-list filter strings (case-insensitive substring match on path).
		this.unstagedFilter = '';
		this.stagedFilter = '';

		this.wireDocument();
		this.wireButtons();
		this.loadStatus();
	}

	GitApp.prototype.t = function(key, fallback) {
		return this.i18n[key] || fallback;
	};

	// ===== Toast =====
	// Wider default; hover pauses the auto-dismiss; click copies to clipboard with confirmation.
	GitApp.prototype.toast = function(message, type) {
		const variant = type === 'error' ? 'is-error' : type === 'success' ? 'is-success' : 'is-default';
		const icon = type === 'error' ? 'bi-x-circle'
			: type === 'success' ? 'bi-check-circle'
			: 'bi-info-circle';

		const $el = $('<div></div>')
			.addClass('git-toast ' + variant)
			.attr('role', 'status')
			.attr('aria-live', 'polite');

		const $icon = $('<i class="bi ' + icon + ' icon"></i>');
		const $body = $('<span class="git-toast-body"></span>').text(message);

		const self = this;
		const TOAST_LIFETIME_MS = 8000;

		$el.append($icon, $body).attr('title', self.t('tooltip_toast_click_to_copy', 'Click to copy'));
		$el.appendTo('#toast-host');

		let dismissTimer = setTimeout(dismiss, TOAST_LIFETIME_MS);
		let copied = false;

		$el.on('mouseenter', function() {
			if (dismissTimer) {
				clearTimeout(dismissTimer);
				dismissTimer = null;
				$el.css('opacity', '1');
			}
		});
		$el.on('mouseleave', function() {
			if (!dismissTimer && !copied) {
				dismissTimer = setTimeout(dismiss, TOAST_LIFETIME_MS);
			}
		});

		$el.on('click', function() {
			copied = true;
			if (dismissTimer) {
				clearTimeout(dismissTimer);
				dismissTimer = null;
			}
			const text = $body.text();
			const afterCopy = function() {
				$el.addClass('copied');
				$body.text(self.t('toast_copied_to_clipboard', 'Copied to clipboard'));
				setTimeout(dismiss, 1500);
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(afterCopy).catch(function() {
					fallbackCopy(text);
					afterCopy();
				});
			} else {
				fallbackCopy(text);
				afterCopy();
			}
		});

		function dismiss() {
			$el.css({ opacity: '0', transform: 'translateY(-4px)' });
			setTimeout(function() { $el.remove(); }, 300);
		}
	};

	GitApp.prototype.fileArea = function(path) {
		if (this.stagedSet.has(path)) return 'staged';
		if (this.unstagedSet.has(path)) return 'unstaged';
		return null;
	};

	GitApp.prototype.fileMetaFor = function(file) {
		return this.fileStateCache.get(file);
	};

	// ===== File list rendering =====
	GitApp.prototype.renderList = function($el, files, area) {
		const self = this;
		$el.empty();
		sortFiles(files).forEach(function(file) {
			const meta = statusMeta(file.x, file.y);
			const $tag = $('<span></span>')
				.addClass('status-tag ' + meta.cls)
				.attr('title', self.t('title_status', 'Status') + ': ' + meta.title)
				.text(meta.label);

			const $name = $('<span class="filename"></span>').text(file.path);

			const actionLabel = area === 'staged' ? '−' : '+';
			const actionTitle = area === 'staged'
				? self.t('title_quick_unstage', 'Unstage')
				: self.t('title_quick_stage', 'Stage');
			const $action = $('<button type="button" class="quick-action"></button>')
				.attr('title', actionTitle)
				.text(actionLabel)
				.on('click', function(e) {
					e.stopPropagation();
					self.stageOrUnstage(file.path);
				});

			const $li = $('<li></li>')
				.attr('data-file', file.path)
				.attr('data-area', area);
			$li.append($tag, $name, $action);

			if (self.selectedFiles.has(file.path)) {
				$li.addClass('selected');
			}

			$li.on('click', function(e) { self.handleRowClick(file.path, e); });
			$li.on('contextmenu', function(e) {
				e.preventDefault();
				// Replace selection with just this file unless it was already multi-selected.
				if (!self.selectedFiles.has(file.path)) {
					self.selectedFiles.clear();
					self.selectedFiles.set(file.path, area);
					self.applySelectionStyles();
				}
				self.openContextMenu(e.clientX, e.clientY, file.path, area, file);
			});

			$el.append($li);
		});

		self.applyFilter(area);
	};

	GitApp.prototype.renderLists = function(data) {
		this.stagedSet = new Set(data.staged.map(function(f) { return f.path; }));
		this.unstagedSet = new Set();
		const self = this;
		data.unstaged.forEach(function(f) {
			if (!self.stagedSet.has(f.path)) self.unstagedSet.add(f.path);
		});

		this.renderList($('#unstaged-list'), data.unstaged, 'unstaged');
		this.renderList($('#staged-list'), data.staged, 'staged');

		$('#branch-name').text(data.branch || '(detached)');

		this.pruneSelection();
		this.syncDiffPane();
		this.updateButtons();
	};

	// ===== File-list selection =====
	GitApp.prototype.handleRowClick = function(file, event) {
		const self = this;
		const $visibleRows = $('li[data-file]').filter(function() { return this.offsetParent !== null; });
		const targetIndex = $visibleRows.toArray().findIndex(function(li) { return li.dataset.file === file; });

		if (event.shiftKey && self.anchor && targetIndex > -1) {
			const anchorIndex = $visibleRows.toArray().findIndex(function(li) { return li.dataset.file === self.anchor; });
			const start = Math.min(anchorIndex, targetIndex);
			const end = Math.max(anchorIndex, targetIndex);
			for (let i = start; i <= end; i++) {
				const li = $visibleRows.get(i);
				self.selectedFiles.set(li.dataset.file, li.dataset.area || 'unstaged');
			}
		} else if (event.ctrlKey || event.metaKey) {
			if (self.selectedFiles.has(file)) {
				self.selectedFiles.delete(file);
			} else {
				self.selectedFiles.set(file, self.fileArea(file) || 'unstaged');
				self.anchor = file;
			}
		} else {
			self.selectedFiles.clear();
			self.selectedFiles.set(file, self.fileArea(file) || 'unstaged');
			self.anchor = file;
		}

		self.applySelectionStyles();
		self.syncDiffPane();
		self.updateButtons();
	};

	GitApp.prototype.applySelectionStyles = function() {
		const self = this;
		$('li[data-file]').each(function() {
			$(this).toggleClass('selected', self.selectedFiles.has(this.dataset.file));
		});
	};

	GitApp.prototype.pruneSelection = function() {
		const self = this;
		const available = new Set();
		$('li[data-file]').each(function() { available.add(this.dataset.file); });
		self.selectedFiles.forEach(function(_, key) {
			if (!available.has(key)) self.selectedFiles.delete(key);
		});
		if (self.anchor && !available.has(self.anchor)) self.anchor = null;
		self.lineSelections.forEach(function(_, file) {
			if (!available.has(file)) self.lineSelections.delete(file);
		});
		if (self.lineAnchor && !available.has(self.lineAnchor.file)) self.lineAnchor = null;
	};

	GitApp.prototype.updateButtons = function() {
		let nUnstagedSelected = 0;
		let nStagedSelected = 0;
		const self = this;
		self.selectedFiles.forEach(function(area) {
			if (area === 'staged') nStagedSelected++; else nUnstagedSelected++;
		});

		$('#stage-selected').prop('disabled', nUnstagedSelected === 0);
		$('#unstage-selected').prop('disabled', nStagedSelected === 0);
		$('#discard-selected').prop('disabled', nUnstagedSelected === 0);
		$('#commit-btn').prop('disabled', self.stagedSet.size === 0);
		self.updateSelectionStatus();
	};

	GitApp.prototype.updateSelectionStatus = function() {
		const $el = $('#diff-status');
		if (!$el.length) return;
		const n = this.selectedFiles.size;
		if (n === 0) $el.text('');
		else if (n === 1) $el.text('1 selected');
		else $el.text(n + ' selected');
	};

	// ===== Filter =====
	// Hide list items whose path doesn't match the per-list filter string.
	// Count displays "visible / total" while a filter is active.
	GitApp.prototype.applyFilter = function(area) {
		const filter = (area === 'unstaged' ? this.unstagedFilter : this.stagedFilter).toLowerCase();
		const $list = $('#' + area + '-list');
		const $items = $list.children('li');
		let visible = 0;
		$items.each(function() {
			const path = this.dataset.file || '';
			const match = !filter || path.toLowerCase().indexOf(filter) >= 0;
			$(this).toggleClass('filtered-out', !match);
			if (match) visible++;
		});
		const total = $items.length;
		const $count = $('#' + area + '-count');
		$count.text(filter && visible !== total ? (visible + ' / ' + total) : String(total));
	};

	GitApp.prototype.setFilter = function(area, value) {
		if (area === 'unstaged') this.unstagedFilter = value || '';
		else if (area === 'staged') this.stagedFilter = value || '';
		this.applyFilter(area);
	};

	// ===== Diff pane =====
	GitApp.prototype.syncDiffPane = function() {
		const self = this;
		const $pane = $('#diff-pane');

		if (self.selectedFiles.size === 0) {
			$pane.html('<div class="diff-empty">' + self.t('text_select_files_to_view_diff', 'Select files to view diff') + '</div>');
			return;
		}

		const selected = new Set(self.selectedFiles.keys());
		$pane.find('.diff-file').each(function() {
			if (!selected.has(this.dataset.file)) $(this).remove();
		});

		self.selectedFiles.forEach(function(area, file) {
			if ($pane.find('.diff-file[data-file="' + cssEscape(file) + '"]').length) return;
			self.loadDiffFor(file, area);
		});
	};

	GitApp.prototype.loadDiffFor = function(file, area) {
		const self = this;
		area = area || self.fileArea(file) || 'unstaged';
		const $pane = $('#diff-pane');

		const stagedTag = area === 'staged'
			? ' <span class="text-muted">(' + self.t('text_staged', 'staged') + ')</span>'
			: '';

		// Placeholder shows disabled action buttons so header layout doesn't jump while loading.
		const $actions = $('<div class="diff-file-actions"></div>')
			.append($('<button type="button" class="btn btn-default btn-sm" disabled></button>').text(self.t('text_loading', 'Loading…')));
		const $placeholder = $(
			'<div class="diff-file" data-file="' + cssEscape(file) + '">' +
				'<div class="diff-file-header">' +
					'<span class="diff-file-meta"><i class="bi bi-file-earmark-code"></i> ' + escapeHtml(file) + stagedTag + '</span>' +
					'<span class="text-muted diff-status">' + self.t('text_loading', 'Loading…') + '</span>' +
					$actions[0].outerHTML +
				'</div>' +
				'<div class="diff-file-body"><div class="diff-empty">' + self.t('text_loading_diff', 'Loading diff…') + '</div></div>' +
			'</div>'
		);
		$placeholder.appendTo($pane);

		$.get(self.baseUrl + '/diff.json', { file: file, staged: area === 'staged' ? 1 : 0 })
			.done(function(res) {
				if (res.error) {
					$placeholder.find('.diff-status').text(res.error);
					$placeholder.find('.diff-file-body').html('<div class="diff-empty">' + escapeHtml(res.error) + '</div>');
					return;
				}
				$placeholder.replaceWith(self.renderDiffBox(file, area, res.diff || ''));
			})
			.fail(function(xhr) {
				let msg = self.t('error_failed_to_load_diff', 'Failed to load diff');
				try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
				$placeholder.find('.diff-status').text(msg);
				$placeholder.find('.diff-file-body').html('<div class="diff-empty">' + escapeHtml(msg) + '</div>');
			});
	};

	GitApp.prototype.renderDiffBox = function(file, area, diffText) {
		const self = this;
		const isUntracked = (self.fileMetaFor(file) || {}).isUntracked;
		const stagedTag = area === 'staged'
			? ' <span class="text-muted">(' + self.t('text_staged', 'staged') + ')</span>'
			: '';

		const $wrapper = $('<div></div>')
			.addClass('diff-file')
			.attr('data-file', file);

		const $close = $('<button type="button" class="btn btn-default btn-sm" title="' + self.t('title_close', 'Close') + '"></button>')
			.html('<i class="bi bi-x"></i>')
			.on('click', function() {
				self.selectedFiles.delete(file);
				self.lineSelections.delete(file);
				self.applySelectionStyles();
				self.syncDiffPane();
				self.updateButtons();
			});

		// Header action buttons sit next to close (X). Untracked → Stage File only;
		// tracked + staged view → Unstage File + Unstage Hunks; tracked + unstaged view
		// → Stage File + Stage Hunks + Discard Hunks.
		const staged = area === 'staged';
		const $actions = $('<div class="diff-file-actions"></div>');
		if (isUntracked) {
			$actions.append(
				$('<button type="button" class="btn btn-primary btn-sm"></button>')
					.html('<i class="bi bi-arrow-right"></i> ' + self.t('title_stage_file', 'Stage File'))
					.on('click', function(e) {
						e.stopPropagation();
						self.stageFiles([file]);
					})
			);
		} else if (staged) {
			$actions.append(
				$('<button type="button" class="btn btn-primary btn-sm"></button>')
					.html('<i class="bi bi-arrow-left"></i> ' + self.t('title_unstage_file', 'Unstage File'))
					.on('click', function(e) {
						e.stopPropagation();
						self.unstageFiles([file]);
					}),
				$('<button type="button" class="btn btn-default btn-sm"></button>')
					.html('<i class="bi bi-arrow-left"></i> ' + self.t('title_unstage_hunks', 'Unstage Hunks'))
					.on('click', function(e) {
						e.stopPropagation();
						self.stageAllHunks(file, area);
					})
			);
		} else {
			$actions.append(
				$('<button type="button" class="btn btn-primary btn-sm"></button>')
					.html('<i class="bi bi-arrow-right"></i> ' + self.t('title_stage_file', 'Stage File'))
					.on('click', function(e) {
						e.stopPropagation();
						self.stageFiles([file]);
					}),
				$('<button type="button" class="btn btn-default btn-sm"></button>')
					.html('<i class="bi bi-arrow-right"></i> ' + self.t('title_stage_hunks', 'Stage Hunks'))
					.on('click', function(e) {
						e.stopPropagation();
						self.stageAllHunks(file, area);
					}),
				$('<button type="button" class="btn btn-default btn-sm"></button>')
					.html('<i class="bi bi-arrow-counterclockwise"></i> ' + self.t('title_discard_hunks', 'Discard Hunks'))
					.on('click', function(e) {
						e.stopPropagation();
						if (!confirm(self.t('text_confirm_discard_hunks', 'Discard all unstaged changes in this file? This cannot be undone.'))) return;
						self.discardFiles([file]);
					})
			);
		}
		$actions.append($close);

		const $header = $('<div class="diff-file-header"></div>')
			.css('cursor', 'pointer')
			.on('click', function(e) {
				if ($(e.target).closest('button').length) return;
				self.stageOrUnstage(file);
			})
			.append(
				$('<span class="diff-file-meta"></span>').html('<i class="bi bi-file-earmark-code"></i> ' + escapeHtml(file) + stagedTag),
				$('<span class="text-muted diff-status"></span>').text(''),
				$actions
			);

		const $body = $('<div class="diff-file-body"></div>');

		const hunks = parseDiff(diffText || '');
		if (!hunks.length) {
			$body.append($('<div class="diff-empty"></div>').text(self.t('text_no_diff', 'No diff content')));
		} else {
			const $table = $('<table style="width: 100%;"></table>');

			hunks.forEach(function(hunk, hunkIdx) {

				// Hunk header row showing the @@ summary.
				const $hunkTr = $('<tr class="hunk-header"></tr>')
					.append($('<td colspan="4"></td>').text(hunk.header));
				$table.append($hunkTr);

				hunk.lines.forEach(function(line, lineIdx) {
					const selectable = line.type === 'add' || line.type === 'del';

					// Two-column line numbers GitHub-style: ctx→both, add→right, del→left.
					const showOld = (typeof line.oldLine === 'number' && isFinite(line.oldLine)) ? line.oldLine : '';
					const showNew = (typeof line.newLine === 'number' && isFinite(line.newLine)) ? line.newLine : '';

					const prefix = line.type === 'add' ? '+ ' : line.type === 'del' ? '- ' : '  ';
					const ln_text = prefix + line.text;

					const $tr = $('<tr></tr>')
						.addClass(line.type)
						.attr('data-hunk', hunkIdx)
						.attr('data-line', lineIdx);

					const $checkTd = $('<td class="check"></td>');
					if (selectable) {
						const sel = self.lineSelections.get(file);
						const initiallySelected = !!(sel && sel.has(hunkIdx + ':' + lineIdx));
						const $cb = $('<input type="checkbox" />')
							.attr('data-hunk', hunkIdx)
							.attr('data-line', lineIdx)
							.attr('data-file', file)
							.prop('checked', initiallySelected);
						if (initiallySelected) $tr.addClass('selected');
						$checkTd.append($cb);
					}
					$tr.append(
						$checkTd,
						$('<td class="gut gut-old"></td>').text(showOld),
						$('<td class="gut gut-new"></td>').text(showNew),
						$('<td class="line"></td>').text(ln_text)
					);

					if (selectable) {
						$tr.css('cursor', 'pointer').on('click', function(e) {
							if ($(e.target).is('input')) return;
							self.handleLineClick(file, hunkIdx, lineIdx, e);
						});
					}

					$table.append($tr);
				});
			});

			$body.append($table);
		}

		$wrapper.append($header, $body);

		// Footer for "Stage Selected Lines" (only when there are hunks).
		if (hunks.length) {
			const $info = $('<span class="selection-info"></span>').attr('data-file', file);
			self.updateSelectionInfo(file, $info);

			const selectedLinesLabel = area === 'staged'
				? self.t('title_unstage_selected_lines', 'Unstage Selected Lines')
				: self.t('title_stage_selected_lines', 'Stage Selected Lines');
			const $stageSelectedBtn = $('<button type="button" class="btn btn-primary btn-sm"></button>')
				.attr('data-file', file)
				.prop('disabled', !self.hasLineSelection(file))
				.html('<i class="bi bi-check2-square"></i> ' + selectedLinesLabel)
				.on('click', function() { self.stageSelectedLines(file, area); });

			$wrapper.append(
				$('<div class="diff-file-footer"></div>').append($info, $stageSelectedBtn)
			);
		}

		if (self.lineAnchor && self.lineAnchor.file === file) self.lineAnchor = null;

		self.wireCheckboxHandlers($wrapper, file);

		return $wrapper;
	};

	GitApp.prototype.wireCheckboxHandlers = function($wrapper, file) {
		const self = this;
		$wrapper.find('input[type="checkbox"][data-file][data-hunk]').each(function() {
			const $cb = $(this);
			const hunkIdx = parseInt($cb.attr('data-hunk'), 10);
			const lineIdx = parseInt($cb.attr('data-line'), 10);
			$cb.on('change', function() {
				self.toggleLineSelection(file, hunkIdx, lineIdx, $cb.prop('checked'), $cb.closest('tr'));
			});
		});
	};

	// ===== Line selection =====
	GitApp.prototype.handleLineClick = function(file, hunkIdx, lineIdx, event) {
		const self = this;
		const set = self.getLineSet(file);

		if (event.shiftKey && self.lineAnchor && self.lineAnchor.file === file) {
			self.selectLineRange(file, self.lineAnchor, { hunkIdx: hunkIdx, lineIdx: lineIdx }, set);
		} else if (event.ctrlKey || event.metaKey) {
			const key = hunkIdx + ':' + lineIdx;
			if (set.has(key)) {
				set.delete(key);
			} else {
				set.set(key, true);
				self.lineAnchor = { file: file, hunkIdx: hunkIdx, lineIdx: lineIdx };
			}
		} else {
			set.clear();
			set.set(hunkIdx + ':' + lineIdx, true);
			self.lineAnchor = { file: file, hunkIdx: hunkIdx, lineIdx: lineIdx };
		}

		self.applyLineSelectionStyles(file);
		self.updateFooterFor(file);
	};

	GitApp.prototype.selectLineRange = function(file, from, to, set) {
		const $wrapper = $('.diff-file[data-file="' + cssEscape(file) + '"]');
		if (!$wrapper.length) return;

		const rows = $wrapper.find('tr[data-hunk][data-line]').filter(function() {
			return $(this).hasClass('add') || $(this).hasClass('del');
		}).toArray();

		const indexOf = function(hunkIdx, lineIdx) {
			return rows.findIndex(function(tr) {
				return parseInt(tr.dataset.hunk, 10) === hunkIdx
					&& parseInt(tr.dataset.line, 10) === lineIdx;
			});
		};

		const a = indexOf(from.hunkIdx, from.lineIdx);
		const b = indexOf(to.hunkIdx, to.lineIdx);
		if (a < 0 || b < 0) return;
		const start = Math.min(a, b);
		const end = Math.max(a, b);

		set.clear();
		for (let i = start; i <= end; i++) {
			const tr = rows[i];
			set.set(tr.dataset.hunk + ':' + tr.dataset.line, true);
		}
	};

	GitApp.prototype.applyLineSelectionStyles = function(file) {
		const $wrapper = $('.diff-file[data-file="' + cssEscape(file) + '"]');
		if (!$wrapper.length) return;
		const set = this.lineSelections.get(file) || new Map();
		$wrapper.find('tr[data-hunk][data-line]').each(function() {
			const $tr = $(this);
			const key = $tr.attr('data-hunk') + ':' + $tr.attr('data-line');
			const selected = set.has(key);
			$tr.toggleClass('selected', selected);
			const $cb = $tr.find('input[type="checkbox"]');
			if ($cb.length) $cb.prop('checked', selected);
		});
	};

	GitApp.prototype.updateFooterFor = function(file) {
		const $wrapper = $('.diff-file[data-file="' + cssEscape(file) + '"]');
		if (!$wrapper.length) return;
		const $info = $wrapper.find('.selection-info');
		if ($info.length) this.updateSelectionInfo(file, $info);
		const $btn = $wrapper.find('.diff-file-footer button');
		if ($btn.length) $btn.prop('disabled', !this.hasLineSelection(file));
	};

	GitApp.prototype.getLineSet = function(file) {
		if (!this.lineSelections.has(file)) this.lineSelections.set(file, new Map());
		return this.lineSelections.get(file);
	};

	GitApp.prototype.toggleLineSelection = function(file, hunkIdx, lineIdx, checked, $row) {
		const self = this;
		const set = self.getLineSet(file);
		const key = hunkIdx + ':' + lineIdx;
		if (checked) {
			set.set(key, true);
			$row.addClass('selected');
		} else {
			set.delete(key);
			$row.removeClass('selected');
		}
		const $wrapper = $('.diff-file[data-file="' + cssEscape(file) + '"]');
		if ($wrapper.length) {
			const $info = $wrapper.find('.selection-info');
			if ($info.length) self.updateSelectionInfo(file, $info);
			const $btn = $wrapper.find('.diff-file-footer button');
			if ($btn.length) $btn.prop('disabled', !self.hasLineSelection(file));
		}
	};

	GitApp.prototype.updateSelectionInfo = function(file, $infoEl) {
		const set = this.lineSelections.get(file);
		const n = set ? set.size : 0;
		if (n === 0) $infoEl.text(this.t('text_no_lines_selected', 'No lines selected'));
		else if (n === 1) $infoEl.text(this.t('text_one_line_selected', '1 line selected'));
		else $infoEl.text(this.t('text_n_lines_selected', '{n} lines selected').replace('{n}', n));
	};

	GitApp.prototype.hasLineSelection = function(file) {
		const set = this.lineSelections.get(file);
		return !!(set && set.size);
	};

	GitApp.prototype.buildSelectionPayload = function(file) {
		const set = this.lineSelections.get(file);
		if (!set) return [];
		const grouped = {};
		set.forEach(function(_, key) {
			const [hunkIdx, lineIdx] = key.split(':');
			if (!grouped[hunkIdx]) grouped[hunkIdx] = [];
			grouped[hunkIdx].push(parseInt(lineIdx, 10));
		});
		const out = [];
		Object.keys(grouped).forEach(function(hi) {
			out.push({ hunkIndex: parseInt(hi, 10), lines: grouped[hi].sort(function(a, b) { return a - b; }) });
		});
		return out;
	};

	// "Stage all hunks" pre-selects every +/- line and reuses the per-line staging pipeline.
	GitApp.prototype.stageAllHunks = function(file, area) {
		const self = this;
		const $box = $('.diff-file[data-file="' + cssEscape(file) + '"]');
		if (!$box.length) return;
		const set = self.getLineSet(file);
		set.clear();
		$box.find('input[type="checkbox"][data-file]').each(function() {
			const $cb = $(this);
			set.set($cb.attr('data-hunk') + ':' + $cb.attr('data-line'), true);
			$cb.prop('checked', true);
			$cb.closest('tr').addClass('selected');
		});
		self.stageSelectedLines(file, area);
	};

	GitApp.prototype.stageSelectedLines = function(file, area) {
		const self = this;
		const staged = area === 'staged';
		const hunks = self.buildSelectionPayload(file);
		if (!hunks.length) {
			self.toast(self.t('error_no_lines_selected', 'Select lines to stage first'), 'error');
			return;
		}
		$.ajax({
			url: self.baseUrl + '/stage_selections.json',
			type: 'POST',
			data: { file: file, staged: staged ? 1 : 0, hunks: hunks },
			dataType: 'json',
		})
			.done(function(res) {
				if (res.error) { self.toast(res.error, 'error'); return; }
				self.lineSelections.delete(file);
				const key = staged ? 'success_selections_unstaged' : 'success_selections_staged';
				self.toast(self.t(key, staged ? 'Selected lines unstaged' : 'Selected lines staged'), 'success');
				self.loadStatus();
			})
			.fail(function(xhr) {
				let msg = self.t(staged ? 'error_failed_to_unstage' : 'error_failed_to_stage', staged ? 'Failed to unstage files' : 'Failed to stage files');
				try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
				self.toast(msg, 'error');
			});
	};

	// ===== AJAX =====
	GitApp.prototype.loadStatus = function() {
		const self = this;
		$.get(self.baseUrl + '/status.json')
			.done(function(data) {
				if (data.error) {
					self.toast(data.error, 'error');
					return;
				}

				// Refresh the untracked-flag cache so renderDiffBox can choose the right header buttons.
				self.fileStateCache.clear();
				(data.unstaged || []).forEach(function(f) {
					if (f.x === '?' && f.y === '?') {
						self.fileStateCache.set(f.path, { isUntracked: true });
					}
				});

				self.renderLists(data);
			})
			.fail(function(xhr) {
				let msg = self.t('error_failed_to_load_status', 'Failed to load git status');
				try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
				self.toast(msg, 'error');
			});
	};

	GitApp.prototype.postJson = function(url, data) {
		return $.ajax({
			url: url,
			type: 'POST',
			data: data,
			dataType: 'json',
		});
	};

	GitApp.prototype.stageFiles = function(files) {
		const self = this;
		self.postJson(self.baseUrl + '/stage.json', { files: files })
			.done(function(res) {
				if (res.error) { self.toast(res.error, 'error'); return; }
				self.loadStatus();
			})
			.fail(function(xhr) {
				let msg = self.t('error_failed_to_stage', 'Failed to stage files');
				try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
				self.toast(msg, 'error');
			});
	};

	GitApp.prototype.unstageFiles = function(files) {
		const self = this;
		self.postJson(self.baseUrl + '/unstage.json', { files: files })
			.done(function(res) {
				if (res.error) { self.toast(res.error, 'error'); return; }
				self.loadStatus();
			})
			.fail(function(xhr) {
				let msg = self.t('error_failed_to_unstage', 'Failed to unstage files');
				try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
				self.toast(msg, 'error');
			});
	};

	GitApp.prototype.discardFiles = function(files) {
		const self = this;
		self.postJson(self.baseUrl + '/discard.json', { files: files })
			.done(function(res) {
				if (res.error) { self.toast(res.error, 'error'); return; }
				self.toast(self.t('success_changes_discarded', 'Changes discarded'), 'success');
				self.loadStatus();
			})
			.fail(function(xhr) {
				let msg = self.t('error_failed_to_discard', 'Failed to discard changes');
				try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
				self.toast(msg, 'error');
			});
	};

	GitApp.prototype.stageOrUnstage = function(file) {
		const area = this.fileArea(file);
		if (area === 'staged') this.unstageFiles([file]);
		else this.stageFiles([file]);
	};

	GitApp.prototype.commitChanges = function(message, amend) {
		const self = this;
		const payload = { message: message };
		if (amend) payload.amend = 1;
		self.postJson(self.baseUrl + '/commit.json', payload)
			.done(function(res) {
				if (res.error) { self.toast(res.error, 'error'); return; }
				$('textarea[name="commit_message"]').val('');
				self.selectedFiles.clear();
				self.toast(self.t('success_changes_committed', 'Changes committed'), 'success');
				self.loadStatus();
			})
			.fail(function(xhr) {
				let msg = self.t('error_failed_to_commit', 'Failed to commit');
				try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
				self.toast(msg, 'error');
			});
	};

	GitApp.prototype.selectedFilesInArea = function(area) {
		const out = [];
		const self = this;
		self.selectedFiles.forEach(function(a, file) {
			if (a === area) out.push(file);
		});
		return out;
	};

	// ===== Right-click context menu =====
	GitApp.prototype.closeContextMenu = function() {
		if (this.$contextMenu) {
			this.$contextMenu.remove();
			this.$contextMenu = null;
		}
	};

	GitApp.prototype.openContextMenu = function(x, y, file, area, fileMeta) {
		const self = this;

		self.closeContextMenu();

		// When the right-clicked file is part of a multi-selection, target
		// every selected file in the same area; otherwise target just this
		// file. The click handler has already swapped selection to just-
		// this-file when it wasn't previously selected.
		const targetPaths = [];
		if (self.selectedFiles.has(file)) {
			self.selectedFiles.forEach(function(a, p) {
				if (a === area) targetPaths.push(p);
			});
		}
		if (!targetPaths.length) targetPaths.push(file);
		const multi = targetPaths.length > 1;
		const n = targetPaths.length;

		const $menu = $('<div class="git-context-menu"></div>');

		const isUntracked = fileMeta.x === '?' && fileMeta.y === '?';
		const isTracked = !isUntracked;
		const staged = area === 'staged';

		const addItem = function(label, opts) {
			const $item = $('<div></div>')
				.addClass('item' + (opts.cls ? ' ' + opts.cls : ''))
				.text(label);
			if (opts.disabled) {
				$item.addClass('disabled');
			} else {
				$item.on('click', function() {
					self.closeContextMenu();
					opts.onClick();
				});
			}
			$menu.append($item);
			return $item;
		};

		const addSeparator = function() { $menu.append($('<div class="separator"></div>')); };

		if (staged) {
			const label = multi
				? self.t('title_unstage_files', 'Unstage {n} files').replace('{n}', n)
				: self.t('title_unstage_file', 'Unstage File');
			addItem(label, { onClick: function() { self.unstageFiles(targetPaths); } });
		} else {
			const label = multi
				? self.t('title_stage_files', 'Stage {n} files').replace('{n}', n)
				: self.t('title_stage_file', 'Stage File');
			addItem(label, { onClick: function() { self.stageFiles(targetPaths); } });
		}

		addSeparator();

		const discardConfirm = multi
			? self.t('text_confirm_discard', 'Discard changes to {n} files? This cannot be undone.').replace('{n}', n)
			: self.t('text_confirm_discard_one', 'Discard local changes to "{file}"? This cannot be undone.').replace('{file}', file);
		addItem(self.t('title_discard_changes', 'Discard Changes'), {
			disabled: isUntracked || staged,
			cls: 'danger',
			onClick: function() {
				if (!confirm(discardConfirm)) return;
				self.discardFiles(targetPaths);
			},
		});

		const untrackConfirm = multi
			? self.t('text_confirm_untrack_many', 'Stop tracking {n} files? They will be removed from the index but kept on disk.').replace('{n}', n)
			: self.t('text_confirm_untrack', 'Stop tracking "{file}"? The file will be removed from the index but kept on disk.').replace('{file}', file);
		addItem(self.t('title_stop_tracking', 'Stop Tracking'), {
			disabled: !isTracked,
			onClick: function() {
				if (!confirm(untrackConfirm)) return;
				self.postJson(self.baseUrl + '/untrack.json', { files: targetPaths })
					.done(function(r) {
						if (r.error) { self.toast(r.error, 'error'); return; }
						self.toast(self.t('success_stopped_tracking', 'Stopped tracking file'), 'success');
						self.loadStatus();
					})
					.fail(function(xhr) {
						let msg = self.t('error_failed_to_untrack', 'Failed to stop tracking');
						try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
						self.toast(msg, 'error');
					});
			},
		});

		addSeparator();

		const deleteConfirm = multi
			? self.t('text_confirm_delete_many', 'Delete {n} files from the working tree? This cannot be undone.').replace('{n}', n)
			: self.t('text_confirm_delete', 'Delete "{file}" from the working tree? This cannot be undone.').replace('{file}', file);
		addItem(self.t('title_delete_file', 'Delete File'), {
			cls: 'danger',
			onClick: function() {
				if (!confirm(deleteConfirm)) return;
				self.postJson(self.baseUrl + '/delete.json', { files: targetPaths })
					.done(function(r) {
						if (r.error) { self.toast(r.error, 'error'); return; }
						self.toast(self.t('success_file_deleted', 'File deleted'), 'success');
						targetPaths.forEach(function(p) {
							self.selectedFiles.delete(p);
							self.lineSelections.delete(p);
						});
						self.loadStatus();
					})
					.fail(function(xhr) {
						let msg = self.t('error_failed_to_delete', 'Failed to delete file');
						try { msg = (JSON.parse(xhr.responseText).error || msg); } catch(e) {}
						self.toast(msg, 'error');
					});
			},
		});

		$menu.appendTo('body').css({ left: '0px', top: '0px' });
		const rect = $menu[0].getBoundingClientRect();
		const maxX = window.innerWidth - rect.width - 4;
		const maxY = window.innerHeight - rect.height - 4;
		$menu.css({
			left: Math.min(x, maxX) + 'px',
			top: Math.min(y, maxY) + 'px',
		});
		self.$contextMenu = $menu;
	};

	// Document-level click/escape handlers; bound once per instance with namespaced .gitApp events.
	GitApp.prototype.wireDocument = function() {
		const self = this;
		$(document).on('click.gitApp', function() { self.closeContextMenu(); });
		$(document).on('keydown.gitApp', function(e) {
			if (e.key === 'Escape') self.closeContextMenu();
		});
		$(window).on('scroll.gitApp', function() { self.closeContextMenu(); });
	};

	// Page-level button wiring (footer buttons in the left column).
	GitApp.prototype.wireButtons = function() {
		const self = this;

		$('#refresh-btn').on('click', function() { self.loadStatus(); });

		$('#stage-selected').on('click', function() {
			const files = self.selectedFilesInArea('unstaged');
			if (files.length) self.stageFiles(files);
		});

		$('#stage-all').on('click', function() {
			const files = $('#unstaged-list li').map(function() { return $(this).attr('data-file'); }).get();
			if (files.length) self.stageFiles(files);
		});

		$('#unstage-selected').on('click', function() {
			const files = self.selectedFilesInArea('staged');
			if (files.length) self.unstageFiles(files);
		});

		$('#discard-selected').on('click', function() {
			const files = self.selectedFilesInArea('unstaged');
			if (!files.length) return;
			const msg = self.t('text_confirm_discard', 'Discard changes to {n} files? This cannot be undone.').replace('{n}', files.length);
			if (!confirm(msg)) return;
			self.discardFiles(files);
		});

		$('#commit-btn').on('click', function() {
			const $ta = $('textarea[name="commit_message"]');
			const $amend = $('input[name="amend"]');
			const msg = $ta.length ? $ta.val() : '';
			const amend = $amend.length ? $amend.prop('checked') : false;
			if (!msg.trim() && !amend) {
				self.toast(self.t('error_commit_message_required', 'A commit message is required'), 'error');
				return;
			}
			self.commitChanges(msg, amend);
		});

		$('textarea[name="commit_message"]').on('keydown', function(e) {
			if (e.ctrlKey && e.key === 'Enter') {
				$('#commit-btn').click();
			}
		});

		$('#unstaged-filter').on('input', function() {
			self.setFilter('unstaged', $(this).val());
		});

		$('#staged-filter').on('input', function() {
			self.setFilter('staged', $(this).val());
		});
	};

});


waitFor('jQuery', ($) => {
	'use strict';

	$.fn.inputCSV = function(config){

		const cfg = $.extend({
			i18n: {
				table: 'Table',
				raw: 'Raw',
				add_row: 'Add Row',
				add_column: 'Add Column',
				column_title: 'Column Title',
				remove: '<i class="icon-times" style="color: #d33;"></i>',
			},
			delimiter: 'auto',
			default_view: 'table',
		}, config);

		return this.each(function(){

			const $textarea = $(this);

			let $wrapper = $textarea.closest('.form-input-csv');

			if (!$wrapper.length) {
				$wrapper = $('<div class="form-input-csv"></div>');
				$textarea.wrap($wrapper);
			}

			const $tabs = $wrapper.find('.csv-view-tabs').length
				? $wrapper.find('.csv-view-tabs')
				: $('<div class="csv-view-tabs btn-group btn-group-sm" role="tablist"></div>').insertBefore($textarea);

			if (!$tabs.find('[data-view="table"]').length) {
				$('<button type="button" class="csv-view-tab btn btn-default btn-sm active" data-view="table">'+ cfg.i18n.table +'</button>').appendTo($tabs);
			}
			if (!$tabs.find('[data-view="raw"]').length) {
				$('<button type="button" class="csv-view-tab btn btn-default btn-sm" data-view="raw">'+ cfg.i18n.raw +'</button>').appendTo($tabs);
			}

			let $table = $wrapper.find('table.csv-table');
			if (!$table.length) {
				$table = $([
					'<table class="table csv-table" style="display: none;">',
					'	<thead><tr></tr></thead>',
					'	<tbody></tbody>',
					'	<tfoot>',
					'		<tr><td colspan="0">',
					'			<button type="button" class="add-row btn btn-default btn-sm"></button>',
					'		</td></tr>',
					'	</tfoot>',
					'</table>'
				].join('\n')).insertAfter($textarea);
				$table.find('.add-row').text(cfg.i18n.add_row);
			}

			function detectDelimiter(string){
				const lines = (string || '').split(/\r?\n/).filter(line => line.trim().length);
				if (!lines.length) return ',';

				const candidates = ['\t', '|', ';', ','];
				for (const delimiter of candidates) {
					if (lines[0].includes(delimiter)) return delimiter;
				}

				return ',';
			}

			function getDelimiter(string){
				return cfg.delimiter === 'auto' ? detectDelimiter(string) : cfg.delimiter;
			}

			// Parse textarea CSV → { columns, rows }
			function parse(string){
				const rows = [];
				const delimiter = getDelimiter(string);
				const lines = (string || '').split(/\r?\n/).filter(l => l.length);
				if (!lines.length) return { columns: [], rows: [] };

				const parseLine = (line) => {
					const out = []; let cur = ''; let inQ = false;
					for (let i = 0; i < line.length; i++){
						const c = line[i];
						if (inQ){
							if (c === '"' && line[i+1] === '"'){ cur += '"'; i++; }
							else if (c === '"'){ inQ = false; }
							else { cur += c; }
						} else {
							if (c === '"') inQ = true;
							else if (c === delimiter){ out.push(cur); cur = ''; }
							else cur += c;
						}
					}
					out.push(cur);
					return out;
				};

				const cells = lines.map(parseLine);
				const columns = cells.shift() || [];
				for (const row of cells){
					const obj = {};
					columns.forEach((col, i) => obj[col] = row[i] ?? '');
					rows.push(obj);
				}
				return { columns, rows };
			}

			// Serialize table → CSV string
			function serialize(){
				const delimiter = getDelimiter($textarea.val());
				const lines = [];
				const columnCount = $table.find('thead tr th').not('.csv-header-actions').length || 0;
				$table.find('thead tr, tbody tr').each(function(){
					const cells = $(this).find('th:not(.csv-header-actions),td:not(:last-child)').map(function(){
						let string = $(this).text();
						if (i18n.indexOf('"') !== -1 || i18n.indexOf(delimiter) !== -1 || i18n.indexOf('\n') !== -1){
							string = '"' + i18n.replace(/"/g, '""') + '"';
						}
						return string;
					}).get();
					if (cells.length || $(this).is('tbody tr')) {
						lines.push(cells.join(delimiter));
					}
				});
				if (!lines.length && columnCount) {
					lines.push(Array(columnCount).fill('').join(delimiter));
				}
				return lines.join('\n');
			}

			// Render table from CSV string
			function render(){
				const { columns, rows } = parse($textarea.val());
				const hasHeaders = columns.length > 0;
				$table.data('has-headers', hasHeaders);

				const $thead = $table.find('thead').empty().append('<tr></tr>');
				columns.forEach(col => {
					if (hasHeaders) {
						$thead.find('tr').append('<th>'+ col +'</th>');
					} else {
						$thead.find('tr').append('<th contenteditable>'+ col +'<button type="button" name="remove_column" class="btn btn-default btn-sm">'+ cfg.remove_icon +'</button></th>');
					}
				});
				if (hasHeaders) {
					$thead.find('tr').append('<th class="csv-header-actions" aria-hidden="true"></th>');
				} else {
					$thead.find('tr').append([
						'<th>',
						'	<button type="button" class="add-column btn btn-default btn-sm"></button>',
						'</th>'
					].join('\n'));
					$table.find('.add-column').text(cfg.i18n.add_column);
				}

				const $tbody = $table.find('tbody').empty();
				if (rows.length){
					rows.forEach(row => {
						const $tr = $('<tr></tr>');
						columns.forEach(col => {
							$tr.append('<td contenteditable>'+ (row[col] ?? '') +'</td>');
						});
						$tr.append([
							'<td>',
							'	<button type="button" name="remove_row" class="btn btn-default btn-sm">',
								cfg.i18n.remove,
							'	</button>',
							'</td>'
						].join('\n'));
						$tbody.append($tr);
					});
				}

				$table.find('tfoot tr td').attr('colspan', columns.length + (hasHeaders ? 1 : 1));
			}

			function setView(view){
				const nextView = view === 'raw' ? 'raw' : 'table';
				if (nextView === 'table') {
					render();
					$textarea.hide();
					$table.show();
				} else {
					$textarea.val(serialize()).trigger('change');
					$table.hide();
					$textarea.show();
				}

				$tabs.find('.csv-view-tab').removeClass('active');
				$tabs.find('[data-view="'+ nextView +'"]').addClass('active');
			}

			$tabs.on('click', '.csv-view-tab', function(e){
				e.preventDefault();
				setView($(this).data('view'));
			});

			setView(cfg.default_view || 'table');

			$table.on('click', '.add-row', function(e){
				e.preventDefault();
				const n = $table.find('thead th:not(:last-child)').length;
				if (!n){
					$table.find('thead tr').append([
						'<th contenteditable>',
						'	<button type="button" name="remove_column" class="btn btn-default btn-sm">',
							cfg.i18n.remove,
						'	</button>',
						'</th>'
					].join('\n'));
				}
				const $tr = $('<tr></tr>');
				$table.find('thead th:not(:last-child)').each(function(){
					$tr.append('<td contenteditable></td>');
				});
				$tr.append([
					'<td>',
					'	<button type="button" name="remove_row" class="btn btn-default btn-sm">',
						cfg.i18n.remove,
					'	</button>',
					'</td>'
				].join('\n'));
				$table.find('tbody').append($tr);
				$textarea.val(serialize()).trigger('change');
			});

			$table.on('click', '.add-column', function(e){
				e.preventDefault();
				if ($table.data('has-headers')) return;
				const title = prompt(cfg.i18n.column_title);

				if (!title) return;

				$table.find('thead tr th:last-child:last-child').before([
					'<th contenteditable>',
						title,
					'	<button type="button" name="remove_column" class="btn btn-default btn-sm">'+ cfg.i18n.remove +'</button>',
					'</th>'
				].join('\n'));

				$table.find('tbody tr').each(function(){
					$(this).find('td:last-child:last-child').before('<td contenteditable></td>');
				});

				const colspan = (parseInt($table.find('tfoot tr td').attr('colspan'), 10) || 0) + 1;
				$table.find('tfoot tr td').attr('colspan', colspan);
				$textarea.val(serialize()).trigger('change');
			});

			$table.on('click', 'button[name="remove_row"]', function(e){
				e.preventDefault();
				$(this).closest('tr').remove();
				$textarea.val(serialize()).trigger('change');
			});

			$table.on('click', 'button[name="remove_column"]', function(e){
				e.preventDefault();

				if ($table.data('has-headers')) return;

				const index = $(this).closest('th').index();

				$table.find('thead tr th').eq(index).remove();
				$table.find('tbody tr').each(function(){
					$(this).find('td').eq(index).remove();
				});

				const colspan = (parseInt($table.find('tfoot tr td').attr('colspan'), 10) || 0) - 1;

				$table.find('tfoot tr td').attr('colspan', colspan);
				$textarea.val(serialize()).trigger('change');
			});

			$table.on('input blur', '[contenteditable]', function(){
				$textarea.val(serialize()).trigger('change');
			});
		});
	};

});

waitFor('jQuery', $ => {

	// Keep-alive
	if (typeof _env !== 'undefined' && _env?.platform?.path) {
		setInterval(function() {
			$.get({
				url: _env.platform.path + 'ajax/keep_alive',
				cache: false
			});
		}, 60e3);
	}

});


waitFor('jQuery', ($) => {

	// AJAX Search
	let timer_ajax_search = null;
	let xhr_search = null;

	$('#search input[name="query"]').on({

		'focus': function(){
			if ($(this).val()) {
				$('#search.dropdown').addClass('open');
			}
		},

		'blur': function(){
			if (!$('#search').filter(':hover').length) {
				$('#search.dropdown').removeClass('open');
			} else {
				$('#search.dropdown').on('blur', function() {
					$('#search.dropdown').removeClass('open');
				});
			}
		},

		'input': function(){

			if (xhr_search) {
				xhr_search.abort();
			}

			let $searchField = $(this);

			if ($searchField.val()) {

				$('#search .results').html([
					'<div class="loader-wrapper text-center">',
					'  <div class="loader" style="width: 48px; height: 48px;"></div>',
					'</div>'
				].join('\n'));

				$('#search.dropdown').addClass('open');

			} else {
				$('#search .results').html('');
				$('#search.dropdown').removeClass('open');
				return;
			}

			clearTimeout(timer_ajax_search);

			timer_ajax_search = setTimeout(function() {
				xhr_search = $.ajax({
					type: 'get',
					async: true,
					cache: false,
					url: _env.backend.url + 'search_results.json?query=' + $searchField.val(),
					dataType: 'json',

					beforeSend: function(jqXHR) {
						jqXHR.overrideMimeType('text/html;charset=' + $('html meta[charset]').attr('charset'));
					},

					error: function(jqXHR, textStatus, errorThrown) {
						$('#search .results').text(textStatus + ': ' + errorThrown);
					},

					success: function(json) {

						$('#search .results').html('');

						if (!$('#search input[name="query"]').val()) {
							$('#search .results').html('Search');
							return;
						}

						// Defense-in-depth: only allow http(s), mailto, root-relative or scheme-less
						// URLs as result links. Today all providers build links via document::ilink()
						// (relative), so this guards against future providers leaking javascript:,
						// data: or protocol-relative (//) URLs.
						function safe_link(url) {
							if (typeof url !== 'string') return '#';
							if (url.startsWith('//')) return '#';                          // Protocol-relative — inherits page scheme
							if (/^(https?:\/\/|mailto:)/i.test(url)) return url;           // Allowed absolute schemes
							if (url.startsWith('/')) return url;                           // Root-relative
							if (!/^[a-z][a-z0-9+.\-]*:/i.test(url)) return url;            // Scheme-less = relative
							return '#';                                                    // Everything else (javascript:, data:, vbscript:, ...)
						}

						$.each(json, function(i, group) {

							if (!group.results.length) return;

							// Build group header and list via DOM APIs so untrusted fields
							// (group.name, result.title, result.description, result.link)
							// can't break out of text/attribute context.
							var $heading = $('<h3>').text(group.name);
							var $ul = $('<ul>').addClass('flex flex-rows flex-nogap').attr('data-group', group.name);

							$('#search .results').append($heading).append($ul);

							$.each(group.results, function(i, result) {

								var $a = $('<a>')
									.addClass('list-group-item')
									.attr('href', safe_link(result.link))
									.css({
										'border-inline-start': '3px solid ' + group.theme.color,
										'background': group.theme.color + '11'
									});

								$('<small>').addClass('id float-end').text('#' + result.id).appendTo($a);
								$('<div>').addClass('title').text(result.title).appendTo($a);
								$('<div>').addClass('description').append($('<small>').text(result.description)).appendTo($a);

								$('<li>').addClass('result').append($a).appendTo($ul);
							});
						});

						if ($('#search .results').html() == '') {
							$('#search .results').html('<p class="text-center no-results"><em>:(</em></p>');
						}
					},
				});
			}, 500);
		}
	});

});


waitFor('jQuery', ($) => {

	function escapeHtml(s) {
		return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	}

	function escapeRegex(s) {
		return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	function highlight(text, query) {
		const escaped = escapeHtml(text);
		if (!query) return escaped;
		const regex = new RegExp('(' + escapeRegex(query) + ')', 'ig');
		return escaped.replace(regex, '<u>$1</u>');
	}

	// Filter
	$('#sidebar input[name="filter"]').on({

		'input': function(){

			const query = $(this).val();
			const q = query.toLowerCase();
			const $menu = $('#sidebar-menu');

			// Restore any previously highlighted text
			$menu.find('.name').each(function() {
				const $name = $(this);
				if ($name.data('original') !== undefined) {
					$name.text($name.data('original'));
				}
			});

			// Reset visibility
			$menu.find('.app, .doc, .group').css('display', '');
			$menu.find('.docs').removeClass('filtered');

			if (!query) {
				return;
			}

			$menu.find('.app').each(function() {

				const $app = $(this);
				const $appLink = $app.children('a');
				const $docsList = $app.children('.docs');
				const $docs = $docsList.find('.doc');

				const appMatches = $appLink.text().toLowerCase().includes(q);

				let hasMatchingDoc = false;
				$docs.each(function() {
					if ($(this).text().toLowerCase().includes(q)) {
						hasMatchingDoc = true;
						return false;
					}
				});

				if (appMatches) {
					// Direct app name match: show app with all its docs expanded
					$app.show();
					$docsList.addClass('filtered');
					$docs.show();
				} else if (hasMatchingDoc) {
					// Only doc(s) match: show app and only matching docs
					$app.show();
					$docsList.addClass('filtered');
					$docs.each(function() {
						if ($(this).text().toLowerCase().includes(q)) {
							$(this).show();
						} else {
							$(this).hide();
						}
					});
				} else {
					$app.hide();
				}
			});

			// Hide groups that ended up with no visible apps
			$menu.find('.group').each(function() {
				const $group = $(this);
				const hasVisible = $group.find('.app').filter(':visible').length > 0;
				$group.css('display', hasVisible ? '' : 'none');
			});

			// Underscore the matching substring inside visible app and doc names
			$menu.find('.app').filter(':visible').find('.name')
				.add($menu.find('.doc').filter(':visible').find('.name'))
				.each(function() {
					const $name = $(this);
					if ($name.data('original') === undefined) {
						$name.data('original', $name.text());
					}
					$name.html(highlight($name.data('original'), query));
				});
		}
	});

	// Toggle docs subset when the disclosure "+" of an app with a `.docs` child is clicked.
	// Clicking the app icon or title follows the app link to its default page.
	// In compact mode icons-only the toggle is hidden by CSS so the link is followed.
	// The app of the current route is expanded server side and can be collapsed the same way.
	$('#sidebar-menu').on('click', '.app > a', function(e) {
		const $app = $(this).closest('.app');
		const $docs = $app.children('.docs');
		if (!$docs.length) return;
		if (!$(e.target).closest('.app-toggle').length) return;
		e.preventDefault();
		$app.toggleClass('expanded');
	});

	// On page load, scroll the sidebar content so the active app is in view (vertically centered).
	$(function() {
		const $content = $('#sidebar .sidebar-content');
		if (!$content.length) return;
		const $active = $content.find('.app.active').first();
		if (!$active.length) return;
		const container = $content[0];
		const el = $active[0];
		const elTop = el.getBoundingClientRect().top - container.getBoundingClientRect().top + container.scrollTop;
		const target = elTop - container.clientHeight / 2 + el.offsetHeight / 2;
		container.scrollTop = Math.max(0, target);
	});

	// Off-canvas drawer
	//
	// On a narrow screen the sidebar stands over the content instead of beside
	// it. The button in the top bar slides it in, and the backdrop, the Escape
	// key and the button itself slide it out again.

	const drawerMode = window.matchMedia('(width < 1024px)');
	const $sidebar = $('#sidebar');
	const $drawerButton = $('#sidebar-drawer-toggle');
	const $drawerBackdrop = $('#sidebar-backdrop');
	const $drawerContent = $('#content');

	let drawerOpen = false;

	if ($sidebar.length && $drawerButton.length) {

		const openDrawer = () => {

			if (drawerOpen) return;
			drawerOpen = true;

			document.body.classList.add('sidebar-open');
			$drawerButton.attr('aria-expanded', 'true');

			// While the drawer stands over the page it is a dialog, and the
			// content behind it is not to be reached
			$sidebar.attr('role', 'dialog').attr('aria-modal', 'true');
			$drawerContent.prop('inert', true);

			// The drawer takes the focus, so the keyboard is in it from the start
			$sidebar[0].focus({preventScroll: true});
		};

		const closeDrawer = (restoreFocus) => {

			if (!drawerOpen) return;
			drawerOpen = false;

			document.body.classList.remove('sidebar-open');
			$drawerButton.attr('aria-expanded', 'false');

			$sidebar.removeAttr('role').removeAttr('aria-modal');
			$drawerContent.prop('inert', false);

			// The button that opened the drawer gets the focus back
			if (restoreFocus) $drawerButton[0].focus({preventScroll: true});
		};

		$drawerButton.on('click', () => {
			if (drawerOpen) closeDrawer(true);
			else openDrawer();
		});

		$drawerBackdrop.on('click', () => closeDrawer(false));

		$(document).on('keydown', (e) => {
			if (e.key !== 'Escape') return;
			closeDrawer(true);
		});

		// The sidebar is a sidebar again when the window grows, so the drawer
		// is closed and the content behind it is free again
		drawerMode.addEventListener('change', (e) => {
			if (e.matches) return;
			closeDrawer(false);
		});
	}
});


waitFor('jQuery', ($) => {
	'use strict';

	$(function() {

		$('input[data-toggle="input-tags"]').each(function() {

			const $input = $(this);

			if ($input.data('input-tags-bound')) return;
			$input.data('input-tags-bound', true);

			let allSuggestions = [];
			try {
				const raw = $input.attr('data-suggestions');
				if (raw) {
					const parsed = JSON.parse(raw);
					if (Array.isArray(parsed)) {
						allSuggestions = parsed.map(String);
					}
				}
			} catch (e) {
				allSuggestions = [];
			}

			const $wrapper = $('<div class="form-input"></div>');
			const $chips = $('<div class="tag-chips"></div>');
			const $editor = $('<input type="text" class="tag-input" autocomplete="off">');
			const $suggestions = $('<ul class="tag-suggestions" hidden></ul>');

			allSuggestions.forEach(function(value) {
				$('<li class="tag-suggestion"></li>')
					.attr('data-value', value)
					.text(value)
					.appendTo($suggestions);
			});

			$wrapper.append($chips).append($editor);
			if (allSuggestions.length) $wrapper.append($suggestions);

			function getTags() {
				return $chips.find('> .tag-chip > .tag-value').map(function() {
					return $(this).text();
				}).get();
			}

			function commit() {
				$input.val(getTags().join(','));
				$input.trigger('change');
			}

			function addTag(value) {
				value = String(value || '').trim();
				if (!value) return false;
				if (getTags().indexOf(value) !== -1) return false;

				const $value = $('<span class="tag-value"></span>').text(value);
				const $remove = $('<button type="button" class="tag-remove" aria-label="Remove">&times;</button>');
				$('<span class="tag-chip"></span>').append($value).append($remove).appendTo($chips);
				commit();
				return true;
			}

			function removeTag(value) {
				let removed = false;
				$chips.find('> .tag-chip').each(function() {
					if ($(this).find('> .tag-value').text() === value) {
						$(this).remove();
						removed = true;
					}
				});
				if (removed) commit();
			}

			function showSuggestions() {
				if (!$suggestions.length) return;

				const q = $editor.val().toLowerCase().trim();
				const tags = getTags();
				let visible = 0;

				$suggestions.find('> .tag-suggestion').each(function() {
					const $li = $(this);
					const value = String($li.data('value') || '');
					const alreadyTagged = tags.indexOf(value) !== -1;
					const matches = !q || value.toLowerCase().indexOf(q) !== -1;
					const show = !alreadyTagged && matches;
					$li.toggle(show);
					if (show) visible++;
				});

				if (visible > 0) {
					$suggestions.removeAttr('hidden');
				} else {
					$suggestions.attr('hidden', 'hidden');
				}
			}

			function hideSuggestions() {
				$suggestions.attr('hidden', 'hidden');
			}

			function commitTyped() {
				const value = $editor.val();
				if (addTag(value)) {
					$editor.val('');
					commit();
				}
				showSuggestions();
			}

			const initial = $input.val() || '';
			initial.split(/\s*,\s*/).forEach(function(v) {
				if (v) {
					const $value = $('<span class="tag-value"></span>').text(v);
					const $remove = $('<button type="button" class="tag-remove" aria-label="Remove">&times;</button>');
					$('<span class="tag-chip"></span>').append($value).append($remove).appendTo($chips);
				}
			});
			$input.val(getTags().join(','));

			$editor.on('focus', showSuggestions);

			$editor.on('input', showSuggestions);

			$editor.on('keydown', function(e) {

				if (e.key === ',' || e.key === ' ' || e.key === 'Enter') {
					if (e.key === ' ' && !$editor.val()) return;
					e.preventDefault();
					commitTyped();
					return;
				}

				if (e.key === 'Escape') {
					hideSuggestions();
					return;
				}

				if (e.key === 'Backspace' && !$editor.val()) {
					e.preventDefault();
					const tags = getTags();
					if (tags.length) removeTag(tags[tags.length - 1]);
					showSuggestions();
				}
			});

			$editor.on('blur', function() {
				hideSuggestions();
				commitTyped();
			});

			$wrapper.on('focusout', function(e) {
				if (!$wrapper[0].contains(e.relatedTarget)) {
					hideSuggestions();
				}
			});

			$suggestions.on('mousedown', '> .tag-suggestion', function(e) {
				e.preventDefault();
				const value = String($(this).data('value') || '');
				if (addTag(value)) {
					$editor.val('');
					commit();
				}
				$editor.focus();
				showSuggestions();
			});

			$chips.on('click', '> .tag-chip > .tag-remove', function(e) {
				e.preventDefault();
				const value = $(this).siblings('.tag-value').text();
				removeTag(value);
				showSuggestions();
			});

			$input.hide().after($wrapper);
		});
	});
});


waitFor('jQuery', function($){

	$('button[name="font_size"]').on('click', function(){
		let new_size = parseInt($(':root').css('--default-text-size').split('px')[0]) + (($(this).val() == 'increase') ? 1 : -1);
		$(':root').css('--default-text-size', new_size + 'px');
		document.cookie = `font_size=${new_size}; Path=${_env.platform.path}; Max-Age=2592000;`;
	});

	$('input[name="theme"]').on('click', function(){
		if ($(this).val() == 'dark') {
			document.cookie = `theme=dark; Path=${_env.platform.path}; Max-Age=2592000;`;
			$('html').addClass('dark-mode');
		} else {
			document.cookie = `theme=light; Path=${_env.platform.path}; Max-Age=2592000;`;
			$('html').removeClass('dark-mode');
		}
	});

});
