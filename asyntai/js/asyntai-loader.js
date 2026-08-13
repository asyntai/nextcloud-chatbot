/**
 * Loads the Asyntai chat widget.
 *
 * The widget is fetched only after the page has finished loading, so Nextcloud
 * is drawn first and page speed does not change. The script runs once per tab.
 */
(function () {
	'use strict'

	if (window.__asyntaiRequested) {
		return
	}

	var state = null
	try {
		state = OCP.InitialState.loadState('asyntai', 'config')
	} catch (e) {
		return
	}

	if (!state || !state.widgetId || !/^asyntai_[A-Za-z0-9]{6,64}$/.test(state.widgetId)) {
		return
	}

	var scriptUrl = state.scriptUrl
	if (typeof scriptUrl !== 'string' || !/^https?:\/\//i.test(scriptUrl)) {
		return
	}

	window.__asyntaiRequested = true

	var load = function () {
		var script = document.createElement('script')
		script.src = scriptUrl
		script.async = true
		script.setAttribute('data-asyntai-id', state.widgetId)
		document.head.appendChild(script)
	}

	if (document.readyState === 'complete') {
		load()
	} else {
		window.addEventListener('load', load)
	}
})()
