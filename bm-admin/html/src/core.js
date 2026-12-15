var core = {
	dd: function(params, isClear) {
		if (isClear === true) console.clear();
		console.log(params);
	},
	delay: function(cb, ms) {
		let timer = 0;
		return function() {
			const context = this, args = arguments;
			clearTimeout(timer);
			timer = setTimeout(() => cb.apply(context, args), ms || 300);
		};
	},
	element: function (tag, options, cb) {
		const node = document.createElement(tag);

		// options là string → innerHTML
		if (typeof options === 'string') {
			node.innerHTML = options;
		}

		// options là object → attributes
		else if (options && typeof options === 'object') {
			if (options.content !== undefined) {
				node.innerHTML = options.content;
			}

			for (let name in options) {
				if (name === 'content') continue;
				node.setAttribute(name, options[name]);
			}
		}

		// callback xử lý node
		if (typeof cb === 'function') {
			cb(node);
		}

		return node;
	},
	loader: function (time = 300, cb) {
		const loader = core.element('div', { class: 'bm-admin-loader' });
		const appLoader = core.element('div', { class: 'bm-admin-loader__wrap' });
		const loading = core.element('div', { class: 'bm-admin-loader__wrap--icon' });

		appLoader.appendChild(loading);
		loader.appendChild(appLoader);
		document.body.appendChild(loader);

		// FadeOut bằng requestAnimationFrame
		let start = null;

		function fade(timestamp) {
			if (!start) start = timestamp;

			const progress = timestamp - start;
			const opacity = Math.max(1 - progress / time, 0);

			loader.style.opacity = opacity;

			if (progress < time) {
				requestAnimationFrame(fade);
			} else {
				loader.remove();
				typeof cb === 'function' && cb(document);
			}
		}

		requestAnimationFrame(fade);
	},
	init: function() {
		core.loader(300, () => {
			const main = document.querySelector('main');
			if (main) {
				main.style.transition = 'opacity 0.3s ease';
				main.style.opacity = 1;
			}
		});
	}
};
