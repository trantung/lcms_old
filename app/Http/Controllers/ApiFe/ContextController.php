<?php

namespace App\Http\Controllers\ApiFe;

use Illuminate\Http\Request;
use App\Models\OpenAiContext;
use App\Models\ContextCustomer;
use App\Models\CommonContext;
use App\Models\ContextCategory;
use App\Models\Category;
use App\Http\Controllers\BaseApiController;

class ContextController extends BaseApiController
{
    public function index(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $query = OpenAiContext::whereNull('deleted_at');
        if(isset($data['category_id'])) {
            $openai_context_ids = ContextCategory::where('category_id', $data['category_id'])->pluck('openai_context_id');
            $query = $query->whereIn('id', $openai_context_ids);
        }
        if (isset($data['level']) && is_array($data['level'])) {
            $query = $query->where(function ($q) use ($data) {
                foreach ($data['level'] as $lvl) {
                    $q->orWhereJsonContains('level', $lvl);
                }
            });
        }
        $search = $data['search'] ?? null;
        if ($search) {
            // Tìm kiếm chính xác theo từ đầy đủ sử dụng REGEXP với word boundary
            $query = $query->whereRaw("name REGEXP ?", ["\\b" . preg_quote($search, '/') . "\\b"]);
        }
        $openAiContextsData = $query->orderBy('id', 'desc')->get();
        $res = [];
        foreach($openAiContextsData as $value)
        {
            $contextData = CommonContext::getDetailContext($value->id, null, $search);
            if(!empty($contextData)){
                $res[] = $contextData;
            }
        }
        return $this->responseSuccess(200, $res);
    }

    public function detail(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $contextDetail = CommonContext::getDetailContext($data['openai_context_id']);
        return $this->responseSuccess(200, $contextDetail);
    }

    public function chatNew(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $contextData = OpenAiContext::find($request['openai_context_id']);
        if(!$contextData) {
            return $this->responseError('404', 'openai_context_id is error');
        }
        $greeting = $contextData->greeting;
        $suggestionForNewChat = json_decode($contextData->suggestion_for_new_chat, true);
        $number_click = $contextData->number_click;
        $contextData->update(['number_click' => $number_click + 1]);
        $data['message'] = '';
        $res = CommonContext::customerChat($data);
        $res['greeting'] = $greeting;
        $res['suggestion_example'] = $suggestionForNewChat['suggestion_example'];
        $res['suggestion_example_vi'] = $suggestionForNewChat['suggestion_example_vi'];
        return $this->responseSuccess(200, $res);
        
    }

    public function contextCustomerHistory(Request $request)
    {
        $task_detail = json_encode([], true);
        $dataRequest = $this->getDataFromRequest($request);
        $contextId = null;
        $userId = $dataRequest['user_id'];
        // $insert = [];
        // ContextCustomer::whereNotNull('id')->update(['task_detail' => json_encode($insert)]);
        $data = CommonContext::getDataHistory($userId);

        return $this->responseSuccess(200, $data);
    }

    public function contextCustomerChat(Request $request)
    {
        $dataRequest = $this->getDataFromRequest($request);
        $res = CommonContext::customerChat($dataRequest);
        return $this->responseSuccess(200, $res);
    }

    public function contextCustomerDetail(Request $request)
    {
        $dataRequest = $this->getDataFromRequest($request);
        $data = CommonContext::getDataDetail($dataRequest);
        return $this->responseSuccess(200, $data);
    }

    public function contextCustomerMessageTranslate(Request $request)
    {
        $dataRequest = $this->getDataFromRequest($request);
        $data = CommonContext::translateMessage($dataRequest);
        return $this->responseSuccess(200, $data);
    }

    public function contextCustomerFix(Request $request)
    {
        $dataRequest = $this->getDataFromRequest($request);
        $data = CommonContext::contextCustomerFix($dataRequest);
        return $this->responseSuccess(200, $data);
    }

    public function contextCustomerContextFinish(Request $request)
    {
        $dataRequest = $this->getDataFromRequest($request);
        $data = CommonContext::contextCustomerFinish($dataRequest);
        return $this->responseSuccess(200, $data);
    }

    public function contextCustomerContextReport(Request $request)
    {
        $dataRequest = $this->getDataFromRequest($request);
        $data = CommonContext::contextCustomerContextReport($dataRequest);
        return $this->responseSuccess(200, $data);
    }

    public function testConversion(Request $request)
    {
        $dataRequest = $this->getDataFromRequest($request);
        $text = $dataRequest['text'];
        $courseId = $dataRequest['courseId'];
        $data = CommonContext::ttsWithConversion($text, $courseId);
        return $this->responseSuccess(200, $data);
    }

    public function getActivatedRoomsCount(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $userId = $data['user_id'] ?? null;
        
        if (!$userId) {
            return $this->responseError('400', 'user_id is required');
        }

        // Đếm số lượng phòng user đã kích hoạt (có trong bảng context_customers)
        $activatedRoomsCount = ContextCustomer::where('user_id', $userId)->count();
        
        // Lấy thông tin chi tiết các phòng đã kích hoạt
        $activatedRooms = ContextCustomer::where('user_id', $userId)
            ->with('openaiContext')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($contextCustomer) {
                return [
                    'context_customer_id' => $contextCustomer->id,
                    'openai_context_id' => $contextCustomer->openai_context_id,
                    'context_name' => $contextCustomer->openaiContext->name ?? 'Unnamed Context',
                    'is_finish' => $contextCustomer->is_finish,
                    'number_task_done' => $contextCustomer->number_task_done,
                    'created_at' => $contextCustomer->created_at,
                    'updated_at' => $contextCustomer->updated_at
                ];
            });

        $result = [
            'total_activated_rooms' => $activatedRoomsCount,
            'activated_rooms' => $activatedRooms,
            'limit_activated_rooms' => 10
        ];

        return $this->responseSuccess(200, $result);
    }
}
