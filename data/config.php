<?php
class config{
	// Welcome to the 4get configuration file
	// When updating your instance, please make sure this file isn't missing
	// any parameters.
	
	// 4get version. Please keep this updated
	const VERSION = 10;
	
	// Will be shown pretty much everywhere.
	const SERVER_NAME = "4get";
	
	// Will be shown in <meta> tag on home page
	const SERVER_SHORT_DESCRIPTION = "4get is a proxy search engine that doesn't suck.";
	
	// Will be shown in server list ping (null for no description)
	const SERVER_LONG_DESCRIPTION = null;
	
	// Add your own themes in "static/themes". Set to "Dark" for default theme.
	// Eg. To use "static/themes/Cream.css", specify "Cream".
	const DEFAULT_THEME = "Dark";
	
	// Enable the API?
	const API_ENABLED = true;
	
	// Display errors. This should ONLY be enabled for debugging and constitutes a security risk.
	const DISPLAY_ERRORS = false;
	
	//
	// 4play settings
	//
	// Enable 4get's /api/v2/provide_sesh endpoint
	const FPLAY_ENABLE_API = false;
	
	// 4play password. Please set this to something secure if you use this extension.
	// This password is used to POST sessions to /api/v2/provide_sesh
	// It's also used as the external endpoint password.
	const FPLAY_PASSWORD = "cnc";
	
	// Endpoint 4get hits to render webpages
	// Eg: null=no endpoint provided
	// Or "https://your-endpoint.com/my-endpoint" (excluding get parameters like &pw)
	const FPLAY_EXTERNAL_ENDPOINT = null;
	
	//
	// RATELIMITING
	// Limits also applies to the captcha page
	//
	
	// Amount of requests allowed before we block
	// Set to 0 to disable ratelimiting
	const RATELIMIT_BURST = 0;
	
	// IP source for ratelimiting. Choices: false for getting the IP directly,
	// or "X-Header-Name" to get the IP from a forwarded header
	const RATELIMIT_IP_SOURCE = false;
	
	// How long till the counter resets? Note: counter resets everytime
	// a new request occurs while being blocked.
	const RATELIMIT_TIME = 2;
	
	// How many seconds to add every time a new request occurs while being blocked?
	const RATELIMIT_PUNISH = 1;
	
	// Add seconds of punishment time to users of the API?
	const RATELIMIT_PUNISH_API = false;
	
	//
	// BOT PROTECTION
	//
	
	// 0 = disabled, 1 = ask for image captcha, @TODO: 2 = invite only (users needs a pass)
	// VERY useful against a targetted attack
	const BOT_PROTECTION = 0;
	
	// if BOT_PROTECTION is set to 1, specify the available datasets here
	// images should be named from 1.png to X.png, and be 100x100 in size
	// Eg. data/captcha/birds/1.png up to 2263.png
	const CAPTCHA_DATASET = [
		// example:
		//["birds", 2263],
		//["fumo_plushies", 1006],
		//["minecraft", 848]
	];
	
	//
	// HMAC SIGNATURES
	//
	// If null, no signatures are added to proxy URLs and resolver targets.
	// If a hex string, will be used as the secret and signatures will be appended.
	// Generate one in a PHP session like this: echo bin2hex(random_bytes(32));
	const HMAC_SECRET = null;
	
	// Time the tokens remain valid, in minutes
	const HMAC_TTL = 720;
	
	// If this regex expression matches on the user agent, it blocks the request
	// Not useful at all against a targetted attack
	const HEADER_REGEX = '/bot|wget|curl|python-requests|scrapy|go-http-client|ruby|yahoo|spider|qwant|meta/i';
	
	// Block clients who present any of the following headers in their request (SPECIFY IN !!lowercase!!)
	// Eg: ["x-forwarded-for", "x-via", "forwarded-for", "via"];
	// Useful for blocking *some* proxies used for botting
	const FILTERED_HEADER_KEYS = [
		//"x-forwarded-for",
		//"x-cluster-client-ip",
		//"x-client-ip",
		//"x-real-ip",
		//"client-ip",
		//"real-ip",
		//"forwarded-for",
		//"forwarded-for-ip",
		//"forwarded",
		//"proxy-connection",
		//"remote-addr",
		//"via"
	];
	
	// Block SSL ciphers used by CLI tools used for botting
	// Basically a primitive version of Cloudflare's browser integrity check
	// ** If curl can still access the site (with spoofed headers), please make sure you use the new apache2 config **
	// https://git.lolcat.ca/lolcat/4get/docs/apache2.md
	const DISALLOWED_SSL = [
		// "TLS_AES_256_GCM_SHA384" // used by WGET and CURL
	];
	
	// Maximal number of searches per captcha key/pass issued. Counter gets
	// reset on every APCU cache clear (should happen once a day).
	// Only useful when BOT_PROTECTION is NOT set to 0
	const MAX_SEARCHES = 100;
	
	// List of domains that point to your servers. Include your tor/i2p
	// addresses here! Must be a valid URL.
	const ADDRESSES = [
		//"https://4get.ca",
	];
	
	// Known 4get instances. MUST use the https protocol if your instance uses
	// it. Is used to generate a distributed list of instances.
	// To appear in the list of an instance, contact the host and if everyone added
	// eachother your serber should appear everywhere.
	const INSTANCES = [
		"https://4get.ca",
		"https://search.fischbytes.de",
		"https://4get.nadeko.net",
		"https://4get.silly.computer",
		"https://4get.sijh.net",
		"https://4get.hbubli.cc",
		"https://4get.lunar.icu",
		"https://4get.dcs0.hu",
		"https://4get.neco.lol",
		"https://4get.edmateo.site",
		"https://4get.sudovanilla.org",
		"https://search.mint.lgbt",
		"https://4get.aishiteiru.moe",
		"https://4.nboeck.de",
		"https://search.yonderly.org",
		"https://4get.lurx.net",
		"https://4get.canine.tools",
		"https://4get.sny.sh",
		"https://4g.opnxng.com",
		"https://s.307200.xyz",
		"https://4get.privadency.com/"
	];
	
	// Default user agent to use for scraper requests. Sometimes ignored to get specific webpages
	// Changing this might break things.
	const USER_AGENT = "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0";
	
	// User agent to use with 4get-friendly APIs
	const USER_AGENT_FRIENDLY = "4get-scrapist (+https://4get.ca)";
	
	// Proxy pool assignments for each scraper
	// false = Use server's raw IP
	// string = will load a proxy list from data/proxies
	// Eg. "onion" will load data/proxies/onion.txt
	const PROXY_DDG = false; // duckduckgo
	const PROXY_YAHOO = false;
	const PROXY_YAHOO_JAPAN = false;
	const PROXY_BRAVE = false;
	const PROXY_GOOGLE = false;
	const PROXY_GOOGLE_API = false;
	const PROXY_GOOGLE_CSE = false;
	const PROXY_STARTPAGE = false;
	const PROXY_QWANT = false;
	const PROXY_BAIDU = false;
	const PROXY_COCCOC = false;
	const PROXY_GHOSTERY = false;
	const PROXY_MARGINALIA = false;
	const PROXY_MOJEEK = false;
	const PROXY_SC = false; // soundcloud
	const PROXY_SWISSCOWS = false;
	const PROXY_SPOTIFY = false;
	const PROXY_SOLOFIELD = false;
	const PROXY_PURILI = false;
	const PROXY_WIBY = false;
	const PROXY_CURLIE = false;
	const PROXY_YT = false; // youtube
	const PROXY_ARCHIVEORG = false;
	const PROXY_SEPIASEARCH = false;
	const PROXY_ODYSEE = false;
	const PROXY_DAILYMOTION = false;
	const PROXY_VIMEO = false;
	const PROXY_YEP = false;
	const PROXY_PINTEREST = false;
	const PROXY_FLICKR = false;
	const PROXY_PIXABAY = false;
	const PROXY_UNSPLASH = false;
	const PROXY_PEXELS = false;
	const PROXY_FIVEHPX = false;
	const PROXY_VSCO = false;
	const PROXY_SEZNAM = false;
	const PROXY_NAVER = false;
	const PROXY_MWMBL = false;
	const PROXY_FTM = false; // findthatmeme
	const PROXY_IMGUR = false;
	const PROXY_CARA = false;
	const PROXY_YANDEX_W = false; // yandex web
	const PROXY_YANDEX_I = false; // yandex images
	const PROXY_YANDEX_V = false; // yandex videos
	const PROXY_SAFEBOORU = false;
	const PROXY_KONACHAN = false;
	const PROXY_YANDERE = false;
	const PROXY_TBIB = false;
	const PROXY_GELBOORU = false;
	
	//
	// Scraper-specific parameters
	//
	
	// GOOGLE CSE & GOOGLE API
	const GOOGLE_CX_ENDPOINT = "d4e68b99b876541f0";
	
	// MARGINALIA
	// Use "null" to default out to HTML scraping OR specify a string to
	// use the API (Eg: "public"). API has less filters.
	const MARGINALIA_API_KEY = null;
	
	// Scrapers to use the API on
	const YEP_USE_API = false;
	const BRAVE_USE_API = false;
}
