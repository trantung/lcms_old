<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MoodleVocabulary extends Model
{
    protected $table = 'moodle_vocabularies';
    protected $fillable = [
        'name', // topic name
        'term',
        'definition_vi',
        'definition_en',
        'example_vi',
        'example_en',
        'transcription',
        'moodle_topic_id'
    ];

    public function topic()
    {
        return $this->belongsTo(MoodleTopic::class, 'moodle_topic_id', 'id');
    }

    public static function getVocabularyByTopicId($topicId)
    {
        return self::where('moodle_topic_id', $topicId)->pluck('name')->toArray();
    }

    public static function getVocabularyByTopicIds($topicIds)
    {
        // Nếu là string dạng "1,2,3", chuyển thành mảng
        if (is_string($topicIds)) {
            $topicIds = array_map('trim', explode(',', $topicIds));
        }
        
        // Nếu là số đơn, chuyển thành mảng
        if (!is_array($topicIds)) {
            $topicIds = [$topicIds];
        }
        
        return self::whereIn('moodle_topic_id', $topicIds)->pluck('name')->toArray();
    }

    public static function generatePrompt($topicId, $count, $level = 1, $topicNameInput = '')
    {
        $topic = '';
        $existingVocabulary = [];
        $excludeText = '';
        
        if(!empty($topicId)) {
            // Xử lý nếu topicId là string dạng "1,2,3,4"
            if (is_string($topicId) && strpos($topicId, ',') !== false) {
                $topicIds = array_map('trim', explode(',', $topicId));
                $moodleTopics = MoodleTopic::whereIn('id', $topicIds)->get();
                
                if($moodleTopics->isNotEmpty()) {
                    // Lấy tên các topics và ghép lại
                    $topicNames = $moodleTopics->pluck('name')->toArray();
                    $topic = implode(", ", $topicNames);
                    
                    // Lấy vocabulary từ tất cả các topics
                    $existingVocabulary = self::getVocabularyByTopicIds($topicIds);
                }
            } else {
                // Xử lý với single topic ID
                $moodleTopic = MoodleTopic::find($topicId);
                if($moodleTopic) {
                    $topic = $moodleTopic->name;
                    $existingVocabulary = self::getVocabularyByTopicId($topicId);
                }
            }
            
            if(!empty($existingVocabulary)) {
                $vocabularyList = implode(", ", $existingVocabulary);
                $excludeText = "\n\nIMPORTANT: Do NOT generate any of these existing terms: {$vocabularyList}\nGenerate completely NEW and DIFFERENT vocabulary terms.";
            }
        }
        // Phân biệt giữa Vocabulary (level 1) và Collocations (level 2)
        if ($level == 2) {
            return self::generateCollocationPrompt($topicNameInput, $count, $excludeText);
        } else {
            return self::generateVocabularyPrompt($topicNameInput, $count, $excludeText);
        }
    }
    
    private static function generateVocabularyPrompt($topic, $count, $excludeText)
    {
        $initialPrompt = "
            You are an expert IELTS vocabulary teacher creating FLASHCARDS for BEGINNER to INTERMEDIATE students (IELTS 4.0-6.0).

            Task: Generate exactly {$count} TOPIC VOCABULARY FLASHCARDS about the topic: \"{$topic}\".

            COURSE: 1000 TOPIC VOCABULARY
            - Focus: Learn INDIVIDUAL WORDS and SHORT PHRASES by topic (emphasize context)
            - Level: Beginner – Intermediate (IELTS 4.0 – 6.0)
            - Target: Build vocabulary foundation for all 4 skills
            - Structure: Each topic contains 15-20 practical, easy-to-use words/phrases

            FLASHCARD DESIGN PRINCIPLES:
            - Make vocabulary EASY TO REMEMBER and PRACTICAL for everyday use
            - Choose INDIVIDUAL WORDS or SHORT DESCRIPTIVE PHRASES (not full collocations)
            - Target IELTS band: 4.0 - 6.0 (beginner to intermediate level)
            - Include useful single words and simple phrases that describe specific concepts
            - Words should be memorable and frequently used in IELTS contexts
            
            ⚠️ CRITICAL - NO DUPLICATES ALLOWED:
            - Each Term MUST be COMPLETELY UNIQUE - NO DUPLICATES within your response
            - Double-check ALL terms before finalizing to ensure NO repetition
            - If you accidentally generate a duplicate, REPLACE it with a different term
            - Every single vocabulary item must be DISTINCT and DIFFERENT from each other
            
            EXAMPLES of Topic Vocabulary:
            - Environment: \"pollution\", \"recycle\", \"waste\", \"climate change\"
            - Home town: \"commuter belt\", \"coastal city\", \"busy and overwhelming\"
            
            DEFINITION REQUIREMENTS:
            - Keep definitions EXTREMELY SHORT (maximum 5-7 words)
            - Use the SIMPLEST, most direct language possible
            - Focus on the MOST COMMON meaning of the word only
            - Avoid any complex or technical explanations
            - Be as CONCISE as possible - shorter is better
            
            EXAMPLE REQUIREMENTS:
            - Keep examples SHORT and SIMPLE (8-12 words maximum)
            - Use EVERYDAY, relatable contexts (daily life, common situations, simple topics)
            - Make examples MEMORABLE and easy to recall
            - Both English and Vietnamese examples should be SHORT and CLEAR
            - Examples should help students REMEMBER the word easily
            
            CRITICAL: You MUST return a JSON object with a \"vocabulary\" key containing an array of vocabulary items.
            
            Required JSON structure (FLASHCARD FORMAT):
            {
                \"vocabulary\": [
                    {
                        \"Term\": \"pollution\",
                        \"definition_vi\": \"sự ô nhiễm\",
                        \"definition_en\": \"harmful substances damaging environment\",
                        \"Example_vi\": \"Ô nhiễm không khí ảnh hưởng đến sức khỏe.\",
                        \"Example_en\": \"Air pollution affects our health badly.\",
                        \"Phonetic\": \"/pəˈluːʃən/\"
                    }
                ]
            }

            Each vocabulary FLASHCARD MUST include ALL of these fields:
            - Term: the English SINGLE WORD or SHORT PHRASE (beginner-intermediate level, practical, commonly used)
            - definition_vi: EXTREMELY SHORT definition in Vietnamese (max 5-7 words)
            - definition_en: EXTREMELY SHORT definition in English (max 5-7 words)
            - Example_vi: SHORT, MEMORABLE Vietnamese example (8-12 words, everyday context)
            - Example_en: SHORT, MEMORABLE English example (8-12 words, everyday context)
            - Phonetic: phonetic transcription (IPA)
            {$excludeText}

            FLASHCARD PRINCIPLES:
            - Choose USEFUL SINGLE WORDS or SHORT PHRASES that students can apply immediately
            - Make it EASY TO REMEMBER with simple definitions and examples
            - Use COMMON, practical words rather than rare academic terms
            - Target beginner-intermediate IELTS level (4.0-6.0)
            - Focus on words that appear frequently in daily conversations and basic IELTS contexts
            - Ensure variety in word types (verbs, adjectives, nouns, useful phrases)
            
            Return exactly {$count} FLASHCARD items in the vocabulary array inside a JSON object with the key \"vocabulary\".
            DO NOT return a plain array. ALWAYS wrap it in an object with the \"vocabulary\" key.
            
            ⚠️ FINAL REMINDER - UNIQUENESS CHECK:
            Before submitting your response, verify that:
            1. ALL {$count} Terms are COMPLETELY DIFFERENT from each other
            2. NO Term appears more than ONCE in your response
            3. Each vocabulary item is UNIQUE and DISTINCT
            
            Remember: FLASHCARDS should be CONCISE, MEMORABLE, and PRACTICAL for building vocabulary foundation!
        ";
        
        return $initialPrompt;
    }
    
    private static function generateCollocationPrompt($topic, $count, $excludeText)
    {
        $initialPrompt = "
            You are an expert IELTS vocabulary teacher creating ADVANCED COLLOCATION FLASHCARDS for INTERMEDIATE to ADVANCED students (IELTS 6.5-8.0).

            Task: Generate exactly {$count} TOPIC COLLOCATION FLASHCARDS about the topic: \"{$topic}\".

            COURSE: 500 TOPIC COLLOCATIONS
            - Focus: Learn NATURAL WORD COMBINATIONS and academic phrases (emphasize accuracy and naturalness)
            - Level: Intermediate – Advanced (IELTS 6.5 – 8.0)
            - Target: Improve Speaking & Writing quality with natural collocations
            - Structure: Each topic contains high-band academic collocations used naturally in IELTS context
            
            COLLOCATION DESIGN PRINCIPLES:
            - Focus on NATURAL WORD COMBINATIONS that native speakers use
            - Choose ACADEMIC COLLOCATIONS and high-band phrases
            - Target IELTS band: 6.5 - 8.0 (intermediate to advanced level)
            - Include collocations that demonstrate sophisticated language use
            - Phrases should sound natural and be commonly used in IELTS Speaking/Writing
            
            ⚠️ CRITICAL - NO DUPLICATES ALLOWED:
            - Each Collocation MUST be COMPLETELY UNIQUE - NO DUPLICATES within your response
            - Double-check ALL collocations before finalizing to ensure NO repetition
            - If you accidentally generate a duplicate, REPLACE it with a different collocation
            - Every single collocation item must be DISTINCT and DIFFERENT from each other
            
            EXAMPLES of Topic Collocations:
            - Environment: \"take measures to protect the environment\", \"cause pollution\", \"reduce carbon footprint\"
            - Home town: \"live on the outskirts\", \"have easy access to amenities\", \"booming population\"
            
            WHAT ARE COLLOCATIONS:
            - Natural combinations of words that frequently appear together
            - Academic phrases that elevate language quality
            - Multi-word expressions that sound natural to native speakers
            - NOT single words, but phrases that work together
            
            DEFINITION REQUIREMENTS:
            - Keep definitions EXTREMELY SHORT (maximum 5-8 words)
            - Use the SIMPLEST, most direct language to explain meaning
            - Focus on the CORE MEANING only, not full explanations
            - Be as CONCISE as possible - shorter is better
            - Avoid lengthy explanations about usage or context
            
            EXAMPLE REQUIREMENTS:
            - Examples should demonstrate IELTS-level usage (Speaking Part 2/3 or Writing Task 2)
            - Show the collocation in a REALISTIC IELTS context
            - Use sophisticated sentence structures when appropriate
            - Both English and Vietnamese examples should sound NATURAL and ACADEMIC
            - Examples should help students use the collocation in their own responses
            
            CRITICAL: You MUST return a JSON object with a \"vocabulary\" key containing an array of collocation items.
            
            Required JSON structure (FLASHCARD FORMAT):
            {
                \"vocabulary\": [
                    {
                        \"Term\": \"take measures to protect the environment\",
                        \"definition_vi\": \"thực hiện biện pháp bảo vệ môi trường\",
                        \"definition_en\": \"take action to safeguard nature\",
                        \"Example_vi\": \"Chính phủ nên thực hiện các biện pháp để bảo vệ môi trường trước khi quá muộn.\",
                        \"Example_en\": \"Governments should take measures to protect the environment before it's too late.\",
                        \"Phonetic\": \"/teɪk ˈmeʒəz tə prəˈtekt ði ɪnˈvaɪrənmənt/\"
                    }
                ]
            }

            Each collocation FLASHCARD MUST include ALL of these fields:
            - Term: the COLLOCATION or MULTI-WORD PHRASE (advanced level, academic, natural-sounding)
            - definition_vi: EXTREMELY SHORT explanation in Vietnamese (max 5-8 words)
            - definition_en: EXTREMELY SHORT explanation in English (max 5-8 words)
            - Example_vi: Natural Vietnamese example in IELTS-appropriate context
            - Example_en: Natural English example in IELTS-appropriate context
            - Phonetic: phonetic transcription (IPA) for the full collocation
            {$excludeText}

            COLLOCATION PRINCIPLES:
            - Choose NATURAL, HIGH-BAND collocations used in IELTS Speaking & Writing
            - Focus on ACADEMIC PHRASES that elevate Lexical Resource score
            - Use SOPHISTICATED language appropriate for band 6.5-8.0
            - Target intermediate-advanced IELTS level (6.5-8.0)
            - Ensure collocations sound NATURAL to native speakers
            - Include a variety of collocation types (verb+noun, adj+noun, adverb+verb, etc.)
            
            Return exactly {$count} COLLOCATION FLASHCARD items in the vocabulary array inside a JSON object with the key \"vocabulary\".
            DO NOT return a plain array. ALWAYS wrap it in an object with the \"vocabulary\" key.
            
            ⚠️ FINAL REMINDER - UNIQUENESS CHECK:
            Before submitting your response, verify that:
            1. ALL {$count} Collocations are COMPLETELY DIFFERENT from each other
            2. NO Collocation appears more than ONCE in your response
            3. Each collocation item is UNIQUE and DISTINCT
            
            Remember: COLLOCATIONS should be NATURAL, ACADEMIC, and help students sound more SOPHISTICATED!
        ";
        
        return $initialPrompt;
    }

}
