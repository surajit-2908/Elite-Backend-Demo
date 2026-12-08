<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PageContentSettingResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "pageContentSettingId" => $this->id,
            "pageName" => $this->page_name,
            "pageContent" => $this->page_content,
            "isActive" => $this->is_active,
        ];
    }
}
