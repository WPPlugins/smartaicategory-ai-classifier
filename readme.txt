=== Smartaicategory AI Classifier ===
Contributors: genealogiepresse
Tags: ai, openai, gemini, taxonomy, categories
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.8.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Suggest WordPress categories for posts using OpenAI, OpenRouter, Google Gemini, Anthropic, Mistral AI, or a local Ollama server.

== Description ==

Smartaicategory AI Classifier analyzes an article and suggests a relevant WordPress category. You can request a suggestion from the block editor, review the classification history, and see classification statistics in the dashboard.
Plugin website: https://smartaicategory.com
= Features =

* Manual category classification in the WordPress block editor (Gutenberg).
* Support for OpenAI, OpenRouter, Google Gemini, Anthropic Claude, Mistral AI, and Ollama.
* Local processing with a self-hosted Ollama server and a locally running model.
* Classification history, dashboard statistics, and AI request logs.
* Provider configuration in the WordPress admin area.
* Fully functional bulk classification with pause, resume, stop and progress controls.
* One active AI provider is used per bulk run, selected in Settings.

== External services ==

When you request an AI category suggestion, the plugin sends a classification prompt containing article content to the configured AI service. The service processes the prompt to suggest a category. For hosted APIs, the request also uses the configured API key for authentication. Consider whether an article contains unpublished or personal information before submitting it to a hosted service.

* **OpenAI:** When you classify an article with OpenAI, the plugin sends the classification request described above to `api.openai.com`. [Services agreement](https://openai.com/policies/services-agreement/) | [Privacy policy](https://openai.com/policies/privacy-policy/)
* **OpenRouter:** When you classify an article with OpenRouter, the plugin sends the classification request to `openrouter.ai`. OpenRouter routes the prompt to a model provider to generate the suggestion. [Terms of service](https://openrouter.ai/terms) | [Privacy policy](https://openrouter.ai/privacy)
* **Google Gemini:** When you classify an article with Gemini, the plugin sends the classification request to Google's Gemini API at `generativelanguage.googleapis.com`. [Gemini API terms](https://ai.google.dev/gemini-api/terms) | [Google privacy policy](https://policies.google.com/privacy)
* **Anthropic:** When you classify an article with Claude, the plugin sends the classification request to Anthropic's Messages API at `api.anthropic.com`. [Commercial terms](https://www.anthropic.com/legal/commercial-terms) | [Privacy policy](https://www.anthropic.com/legal/privacy)
* **Mistral AI:** When you classify an article with Mistral AI, the plugin sends the classification request to `api.mistral.ai`. [Terms of service](https://mistral.ai/terms/) | [Privacy policy](https://mistral.ai/terms/#privacy-policy)
* **Ollama:** When you classify an article with Ollama, the plugin sends the classification prompt to the configured Ollama server. If you operate the server yourself and run the model locally, the article can be processed on your own infrastructure without a hosted AI API key. If you use a server operated by someone else, that operator receives the prompt and its terms and privacy policy apply. Ollama's license and service terms are available from its official website and are not included as a remote dependency of this plugin.
The following information may be transmitted to the selected provider:

* Article title
* Article content
* Classification prompt
* Provider configuration selected by the administrator

No data is transmitted unless a site administrator explicitly configures and uses an AI provider.

== Installation ==

1. Install SMART AI Category Classifier from the Plugins screen in WordPress, or use **Plugins > Add New > Upload Plugin** to install the plugin ZIP.
2. Activate the plugin and open **SMART AI Classifier** in the WordPress admin menu.
3. Review the External services section above and select the provider that should process your articles.
4. Enter the provider's API key if required, or configure your Ollama server, then save the settings.
5. Open a post in the block editor and request a category suggestion.

== Frequently Asked Questions ==

= Do I need an API key? =

OpenAI, OpenRouter, Google Gemini, Anthropic, and Mistral AI require an API key. A locally running Ollama model does not require a hosted AI API key.

= Can I keep unpublished article content on my own infrastructure? =

Yes. Configure Ollama to use a server you control and a locally running model. Choosing a hosted API instead sends the classification prompt, including article content, to that service.

= Can I classify several posts at once? =

Yes. The bulk screen processes published posts with the single provider configured in Settings, with no plugin-side usage restriction.

== Screenshots ==

1. Main dashboard
2. AI provider settings
3. OpenAI configuration
4. Ollama configuration
5. Classification history
6. Block editor integration
7. Statistics dashboard
8. Logs viewer

== Changelog ==

= 1.8.8 =

* Simplified the WordPress.org package to expose all included features without restrictions.
* Enabled fully functional bulk classification for all users with the configured AI provider.
* Corrected UTF-8 labels in bulk-processing progress and execution logs.

= 1.8.7 =

* Replaced direct provider-log writes with the WordPress Filesystem API.
* Removed unstable remote repository URLs from plugin metadata and third-party notices.
* Prepared a public website download instead of relying on a private GitHub release URL.

= 1.8.6 =

* Clarified nonce-protected AJAX input handling for Plugin Check.
* Documented file-scoped view variables and read-only GET navigation.
* Stopped connection tests and API calls for providers without configured credentials.
* Reduced repeated provider errors and no longer records successful HTTP responses.

= 1.8.5 =

* Aligned the dashboard, history, navigation, cards, and help system with a consistent visual style.
* Added compact top and bottom navigation to all available plugin pages.

= 1.8.4 =

* Sanitized nested group, rule, and weight form submissions before processing.
* Documented nonce verification for bounded bulk AJAX requests and read-only GET filters.
* Reduced Plugin Check false positives in view-scoped variables.

= 1.8.2 =

* Renamed the display name and text domain to match the WordPress.org slug.
* Declared the PHP 8.2 requirement in the plugin header.
* Sanitized and validated configuration imports before saving nested values.
* Limited block-editor assets to post editing screens.

= 1.8.0 =

* Updated the readme to document AI services and distinguish hosted classification from local processing.

= 1.0.0 =

* Initial public release with manual classification, block editor integration, classification history, dashboard statistics, and AI request logging.
* Added support for OpenAI, Google Gemini, Anthropic, Mistral AI, and Ollama.

== Upgrade Notice ==

= 1.0.0 =

First public release of SMART AI Category Classifier.

== Third-party libraries ==

This plugin bundles [Chart.js](https://www.chartjs.org/) for dashboard charts. Chart.js is copyright the Chart.js contributors and is distributed under the MIT license included with this plugin in `license.txt`.
