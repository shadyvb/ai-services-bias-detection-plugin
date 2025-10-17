# WP Inclusive Language Checker

A WordPress plugin that uses AI (Google Gemini via AI Services plugin) to analyze post content for unconscious bias, non-inclusive language, and cultural sensitivity issues.

## Features

- **AI-Powered Analysis**: Leverages Google Gemini to detect inclusive language issues
- **Editor Integration**: Seamless sidebar integration in the WordPress block editor
- **Comprehensive Categories**: Checks for gender bias, ableism, ageism, cultural insensitivity, socioeconomic bias, religious bias, LGBTQ+ exclusion, and mental health stigma
- **Educational Context**: Provides educational content explaining why certain language matters
- **Severity Levels**: Rates issues as low, medium, or high impact
- **Actionable Suggestions**: Offers specific alternative wording for more inclusive content

## Requirements

- **WordPress**: 6.5.0 or higher
- **PHP**: 8.2 or higher
- **AI Services Plugin**: Required dependency for AI functionality

## Installation

1. Install and activate the [AI Services plugin](https://wordpress.org/plugins/ai-services/)
2. Configure Google Gemini API in AI Services settings
3. Upload the `wp-inclusive-language-checker` folder to `/wp-content/plugins/`
4. Activate the plugin through the WordPress admin

## Usage

1. Open any post in the WordPress block editor
2. Look for the "Inclusive Language Checker" panel in the right sidebar
3. Add content to your post (title and/or body)
4. Click "Check for Inclusive Language" button
5. Review the analysis results and suggested improvements
6. Use the educational context to understand the impact of language choices

## How It Works

The plugin sends your post title and content to Google Gemini with a specialized prompt that checks for various categories of bias and non-inclusive language. The AI analyzes the content and returns structured feedback including:

- Exact problematic phrases
- Location (title or content)
- Category of bias
- Severity level
- Specific suggestions for improvement
- Educational context about the impact

## Development

### Environment Setup

```bash
# Install dependencies
npm install

# Start development environment
wp-env start

# Build assets
npm run build

# Start development server
npm run start
```

### Project Structure

```
wp-inclusive-language-checker/
├── inclusive-language-checker.php     # Main plugin file
├── src/
│   ├── index.js                       # Editor registration
│   ├── components/
│   │   ├── InclusiveLanguagePanel.js  # Main sidebar component
│   │   ├── ResultsList.js             # Results display
│   │   └── icons.js                   # UI icons
│   └── style.scss                     # Component styles
├── includes/
│   ├── class-autoloader.php           # PHP autoloader
│   ├── class-rest-controller.php      # REST API handler
│   └── class-ai-service.php           # AI service integration
├── build/                             # Compiled assets
└── _docs/
    └── implementation-plan.md         # Development documentation
```

## API Endpoints

### Analyze Content
- **Endpoint**: `POST /wp-json/inclusive-checker/v1/analyze`
- **Parameters**:
  - `title` (string): Post title
  - `content` (string): Post content
  - `post_id` (integer, optional): Post ID for tracking
- **Response**: JSON with analysis results

## Security

- Requires `edit_posts` capability
- Verifies WordPress nonces
- Sanitizes all input data
- Escapes all output
- No sensitive data storage

## Contributing

This is a Proof of Concept (POC) implementation following WordPress development best practices:

- Clean, readable code with comprehensive documentation
- Simple architecture avoiding unnecessary abstractions
- Following WordPress Coding Standards
- Using modern PHP 8.2+ and ES6+ features
- Testable code structure for future enhancements

## Future Enhancements

- Inline annotations in the editor
- Bulk content checking
- Customizable severity thresholds
- User preferences and settings
- Integration with other AI models
- Performance optimizations and caching
- Export functionality for reports

## License

GPL-2.0-or-later

## Credits

Developed as a demonstration of AI capabilities in promoting diversity and inclusion in content creation.
