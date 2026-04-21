<?php

namespace App\Helpers;

/**
 * Helper class để render bài viết SEO từ JSON response thành HTML
 */
class SeoArticleRenderer
{
    /**
     * Render toàn bộ bài viết thành HTML
     * 
     * @param array $article JSON article data từ API response
     * @return string HTML content
     */
    public static function renderFullArticle($article)
    {
        $html = '';
        
        // Render title
        $html .= self::renderTitle($article['title'] ?? '');
        
        // Render introduction
        $html .= self::renderIntroduction($article['introduction'] ?? '');
        
        // Render sections
        if (isset($article['sections']) && is_array($article['sections'])) {
            foreach ($article['sections'] as $section) {
                $html .= self::renderSection($section);
            }
        }
        
        return $html;
    }
    
    /**
     * Render tiêu đề H1
     * 
     * @param string $title
     * @return string
     */
    public static function renderTitle($title)
    {
        return "<h1>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</h1>\n\n";
    }
    
    /**
     * Render đoạn mở bài
     * 
     * @param string $introduction
     * @return string
     */
    public static function renderIntroduction($introduction)
    {
        return "<p>" . htmlspecialchars($introduction, ENT_QUOTES, 'UTF-8') . "</p>\n\n";
    }
    
    /**
     * Render một section (H2)
     * 
     * @param array $section
     * @return string
     */
    public static function renderSection($section)
    {
        $html = '';
        
        // Render H2 title
        if (isset($section['h2_title'])) {
            $html .= "<h2>" . htmlspecialchars($section['h2_title'], ENT_QUOTES, 'UTF-8') . "</h2>\n\n";
        }
        
        // Render content (đoạn dẫn dưới H2)
        if (isset($section['content']) && !empty($section['content'])) {
            $html .= "<p>" . htmlspecialchars($section['content'], ENT_QUOTES, 'UTF-8') . "</p>\n\n";
        }
        
        // Render subsections (H3)
        if (isset($section['subsections']) && is_array($section['subsections'])) {
            foreach ($section['subsections'] as $subsection) {
                $html .= self::renderSubsection($subsection);
            }
        }
        
        // Render list items (nếu có)
        if (isset($section['list_items']) && is_array($section['list_items']) && count($section['list_items']) > 0) {
            $html .= self::renderList($section['list_items']);
        }
        
        return $html;
    }
    
    /**
     * Render một subsection (H3)
     * 
     * @param array $subsection
     * @return string
     */
    public static function renderSubsection($subsection)
    {
        $html = '';
        
        // Render H3 title
        if (isset($subsection['h3_title'])) {
            $html .= "<h3>" . htmlspecialchars($subsection['h3_title'], ENT_QUOTES, 'UTF-8') . "</h3>\n\n";
        }
        
        // Render paragraphs
        if (isset($subsection['paragraphs']) && is_array($subsection['paragraphs'])) {
            foreach ($subsection['paragraphs'] as $paragraph) {
                $html .= "<p>" . htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') . "</p>\n\n";
            }
        }
        
        // Render list items (nếu có)
        if (isset($subsection['list_items']) && is_array($subsection['list_items']) && count($subsection['list_items']) > 0) {
            $html .= self::renderList($subsection['list_items']);
        }
        
        return $html;
    }
    
    /**
     * Render danh sách bullet points
     * 
     * @param array $items
     * @return string
     */
    public static function renderList($items)
    {
        if (empty($items) || !is_array($items)) {
            return '';
        }
        
        $html = "<ul>\n";
        foreach ($items as $item) {
            $html .= "  <li>" . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . "</li>\n";
        }
        $html .= "</ul>\n\n";
        
        return $html;
    }
    
    /**
     * Render meta tags cho SEO
     * 
     * @param array $article
     * @return string
     */
    public static function renderMetaTags($article)
    {
        $html = '';
        
        if (isset($article['title'])) {
            $html .= '<meta property="og:title" content="' . htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        
        if (isset($article['meta_description'])) {
            $html .= '<meta name="description" content="' . htmlspecialchars($article['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta property="og:description" content="' . htmlspecialchars($article['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        
        return $html;
    }
    
    /**
     * Lấy statistics từ article
     * 
     * @param array $article
     * @return array
     */
    public static function getStatistics($article)
    {
        return $article['statistics'] ?? [
            'total_words' => 0,
            'keyword_count' => 0,
            'h2_count' => 0,
            'h3_count' => 0
        ];
    }
    
    /**
     * Validate article structure
     * 
     * @param array $article
     * @return array ['valid' => bool, 'errors' => array]
     */
    public static function validateArticle($article)
    {
        $errors = [];
        
        // Check required fields
        if (empty($article['title'])) {
            $errors[] = 'Missing title';
        }
        
        if (empty($article['introduction'])) {
            $errors[] = 'Missing introduction';
        }
        
        if (empty($article['sections']) || !is_array($article['sections'])) {
            $errors[] = 'Missing or invalid sections';
        } else {
            // Check H2 count
            if (count($article['sections']) !== 3) {
                $errors[] = 'Must have exactly 3 H2 sections, found: ' . count($article['sections']);
            }
        }
        
        // Check statistics
        if (isset($article['statistics'])) {
            $stats = $article['statistics'];
            
            if (isset($stats['total_words']) && ($stats['total_words'] < 1050 || $stats['total_words'] > 1090)) {
                $errors[] = 'Word count out of range: ' . $stats['total_words'] . ' (should be 1050-1090)';
            }
            
            if (isset($stats['keyword_count']) && ($stats['keyword_count'] < 13 || $stats['keyword_count'] > 15)) {
                $errors[] = 'Keyword count out of range: ' . $stats['keyword_count'] . ' (should be 13-15)';
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Extract plain text từ article (không có HTML tags)
     * 
     * @param array $article
     * @return string
     */
    public static function extractPlainText($article)
    {
        $text = '';
        
        // Title
        $text .= ($article['title'] ?? '') . "\n\n";
        
        // Introduction
        $text .= ($article['introduction'] ?? '') . "\n\n";
        
        // Sections
        if (isset($article['sections']) && is_array($article['sections'])) {
            foreach ($article['sections'] as $section) {
                $text .= ($section['h2_title'] ?? '') . "\n\n";
                $text .= ($section['content'] ?? '') . "\n\n";
                
                if (isset($section['subsections']) && is_array($section['subsections'])) {
                    foreach ($section['subsections'] as $subsection) {
                        $text .= ($subsection['h3_title'] ?? '') . "\n\n";
                        
                        if (isset($subsection['paragraphs']) && is_array($subsection['paragraphs'])) {
                            $text .= implode("\n\n", $subsection['paragraphs']) . "\n\n";
                        }
                    }
                }
            }
        }
        
        return trim($text);
    }
    
    /**
     * Render article với WordPress-style formatting
     * 
     * @param array $article
     * @return string
     */
    public static function renderForWordPress($article)
    {
        $html = self::renderFullArticle($article);
        
        // Add WordPress-specific classes
        $html = str_replace('<h1>', '<h1 class="entry-title">', $html);
        $html = str_replace('<h2>', '<h2 class="wp-block-heading">', $html);
        $html = str_replace('<h3>', '<h3 class="wp-block-heading">', $html);
        $html = str_replace('<p>', '<p class="has-medium-font-size">', $html);
        
        return $html;
    }
    
    /**
     * Convert article to JSON-LD structured data cho SEO
     * 
     * @param array $article
     * @param string $url Article URL
     * @param string $author Author name
     * @return string JSON-LD script tag
     */
    public static function generateJsonLd($article, $url, $author = 'Admin')
    {
        $jsonLd = [
            "@context" => "https://schema.org",
            "@type" => "Article",
            "headline" => $article['title'] ?? '',
            "description" => $article['meta_description'] ?? '',
            "author" => [
                "@type" => "Person",
                "name" => $author
            ],
            "datePublished" => date('c'),
            "url" => $url
        ];
        
        if (isset($article['statistics']['total_words'])) {
            $jsonLd['wordCount'] = $article['statistics']['total_words'];
        }
        
        $json = json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        
        return '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>';
    }
}

