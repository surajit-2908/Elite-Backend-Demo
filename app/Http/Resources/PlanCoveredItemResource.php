<?php

namespace App\Http\Resources;

use App\Models\PlanCoveredItem;
use App\Traits\ImageCompressor;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PlanCoveredItemResource extends JsonResource
{
    use ImageCompressor;

    public function toArray($request)
    {
        return [
            'planCoverItemId' => $this->id,
            'image' => ($this->image && Storage::disk('s3')->exists($this->image)) ? Storage::disk('s3')->url($this->image) : null,
            'imageThumbnail' => ($this->image_thumbnail && Storage::disk('s3')->exists($this->image_thumbnail)) ? Storage::disk('s3')->url($this->image_thumbnail) : $this->getImageThumbnail(),
            'title' => $this->title,
            'description' => $this->description,
            'averageCostForRepair' => $this->average_cost_for_repair,
            'averageCostForReplacement' => $this->average_cost_for_replacement,
            'coverageHighlights' => $this->coverage_highlights,
            'additionalInformation' => $this->additional_information,
            'whatWeCover' => $this->what_we_cover,
            'typeOfSystemWeCover' => $this->type_of_system_we_cover,
            'additionalInformationForWhatWeCover' => $this->additional_information_for_what_we_cover,
            'notCovered' => $this->not_covered,
            'followingSystemTypesNotCovered' => $this->following_system_types_not_covered,
            'additionalInformationForNotCovered' => $this->additional_information_for_not_covered,
            'freonCoverage' => $this->freon_coverage,
            'maximumCoverage' => $this->maximum_coverage,
            'standardPrice' => $this->standard_price,
            'customPrice' => $this->custom_price,
            'maximumCoverageIncreaseFee' => $this->maximum_coverage_increase_fee,
            'maximumCoverageDecreaseFee' => $this->maximum_coverage_decrease_fee,
            'maximumAllowedDecrease' => $this->maximum_allowed_decrease,
            'maximumAllowedIncrease' => $this->maximum_allowed_increase,
            'itemRemovalPrice' => $this->item_removal_price,
            'itemType' => $this->item_type,
            'isActive' => $this->is_active,
        ];
    }

    private function getImageThumbnail()
    {
        if (($this->image && Storage::disk('s3')->exists($this->image))) {
            $compressedImageStream = $this->compressImage(Storage::disk('s3')->url($this->image), 256, 300);
            $fileName = \Illuminate\Support\Str::uuid()->toString();
            Storage::disk('s3')->put("plan/covered-item/{$fileName}.png", $compressedImageStream, 'public');
            PlanCoveredItem::where([
                'id' => $this->id,
            ])->update([
                "image_thumbnail" => "plan/covered-item/{$fileName}.png"
            ]);
            return Storage::disk('s3')->url("plan/covered-item/{$fileName}.png");
        } else {
            return null;
        }
    }
}
