<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;
use \OpenAI;

class LumosAiRender extends Model
{
    public static function renderStep1($content)
    {
        $system_prompt = LumosPrompt::getPromptStep1();
        $yourApiKey = getenv('API_KEY_NEW');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                    "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => $content

               ],
            ],
        ]);
        return $chat;
    }

    public static function renderStep2($content)
    {
        $system_prompt = LumosPrompt::getPromptStep2();
        $yourApiKey = getenv('API_KEY_NEW');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                    "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => $content

               ],
            ],
        ]);
        return $chat;
    }

    public static function renderStep3($content)
    {
        $system_prompt = LumosPrompt::getPromptStep3();
        $yourApiKey = getenv('API_KEY_NEW');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                    "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => $content

               ],
            ],
        ]);
        return $chat;
    }

    public static function formatData($data)
    {
        return $data;
    }
}
