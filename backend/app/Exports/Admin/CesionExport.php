<?php

namespace App\Exports\Admin;

use App\Models\Auction;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CesionExport implements FromQuery, WithColumnFormatting, WithColumnWidths, WithCustomChunkSize, WithHeadings, WithMapping, WithStyles
{
	public function chunkSize(): int
	{
		return 250;
	}

	public function query(): Builder
	{
		return Auction::query()
			->with([
				'best_offer' => function ($query) {
					$query->with(['user:id,firstname,lastname']);
				},
			])
			->withCount(['favorites', 'offers'])
			->select(
				'auctions.*',
				'actives.name as active',
				'actives.address',
				'actives.city',
				'provinces.name as province',
				'auction_statuses.name as status',
			)
			->join('actives', 'auctions.active_id', '=', 'actives.id')
			->join('provinces', 'actives.province_id', '=', 'provinces.id')
			->join('auction_statuses', 'auctions.auction_status_id', '=', 'auction_statuses.id')
			->where('auctions.auction_type_id', 3)
			->orderBy('auctions.id');
	}

	public function headings(): array
	{
		return [
			__('fields.cesions.juzgado'),
			__('fields.cesions.id'),
			__('fields.cesions.active_id'),
			__('fields.cesions.auto'),
			__('fields.cesions.title'),
			__('fields.cesions.active'),
			__('fields.cesions.status'),
			__('fields.cesions.start_date'),
			__('fields.cesions.end_date'),
			__('fields.cesions.appraisal_value'),
			__('fields.cesions.start_price'),
			__('fields.cesions.commission'),
			__('fields.cesions.favorites'),
			__('fields.cesions.offers'),
			__('fields.cesions.best_offer'),
			__('fields.cesions.best_offerer'),
			__('fields.cesions.best_offer_date'),
			__('fields.cesions.views'),
			__('fields.cesions.created_at'),
			__('fields.cesions.updated_at'),
			__('fields.cesions.description'),
			__('fields.cesions.land_registry'),
			__('fields.cesions.technical_specifications'),
			__('fields.cesions.conditions'),
			__('fields.cesions.link_rewrite'),
		];
	}

	public function map($item): array
	{
		$bestOffer = $item->best_offer;
		$bestOfferer = '';

		if ($bestOffer && $bestOffer->user) {
			$bestOfferer = trim($bestOffer->user->firstname . ' ' . $bestOffer->user->lastname);
		}

		return [
			$item->juzgado,
			$item->id,
			$item->active_id,
			$item->auto,
			$item->title,
			$item->active,
			$item->status,
			$item->start_date,
			$item->end_date,
			$item->appraisal_value,
			$item->start_price,
			$item->commission,
			$item->favorites_count ?? 0,
			$item->offers_count ?? 0,
			$bestOffer ? $bestOffer->import : '',
			$bestOfferer,
			$bestOffer ? $bestOffer->created_at : '',
			$item->views,
			$item->created_at,
			$item->updated_at,
			$this->plainText($item->description),
			$this->plainText($item->land_registry),
			$this->plainText($item->technical_specifications),
			$this->plainText($item->conditions),
			brand_url('subasta/') . $item->link_rewrite,
		];
	}

	private function plainText(?string $value): string
	{
		if (empty($value)) {
			return '';
		}

		$text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = preg_replace('/\s+/u', ' ', $text) ?? $text;

		return mb_substr(trim($text), 0, 32767);
	}

	public function columnFormats(): array
	{
		return [
			'H' => NumberFormat::FORMAT_DATE_DDMMYYYY,
			'I' => NumberFormat::FORMAT_DATE_DDMMYYYY,
			'J' => NumberFormat::FORMAT_NUMBER_00,
			'K' => NumberFormat::FORMAT_NUMBER_00,
			'N' => NumberFormat::FORMAT_NUMBER_00,
			'O' => NumberFormat::FORMAT_NUMBER_00,
			'Q' => NumberFormat::FORMAT_DATE_DDMMYYYY,
			'S' => NumberFormat::FORMAT_DATE_DDMMYYYY,
			'T' => NumberFormat::FORMAT_DATE_DDMMYYYY,
		];
	}

	public function columnWidths(): array
	{
		return [
			'A' => \App\Models\Export::SIZE_VERY_LARGE,
			'B' => \App\Models\Export::SIZE_ID,
			'C' => \App\Models\Export::SIZE_ID,
			'D' => \App\Models\Export::SIZE_NORMAL,
			'E' => \App\Models\Export::SIZE_COMPLETE_NAME,
			'F' => \App\Models\Export::SIZE_NAME,
			'G' => \App\Models\Export::SIZE_NORMAL,
			'H' => \App\Models\Export::SIZE_DATE,
			'I' => \App\Models\Export::SIZE_DATE,
			'J' => \App\Models\Export::SIZE_NUMBER_SHORT,
			'K' => \App\Models\Export::SIZE_NUMBER_SHORT,
			'L' => \App\Models\Export::SIZE_NUMBER_SHORT,
			'M' => \App\Models\Export::SIZE_NORMAL,
			'N' => \App\Models\Export::SIZE_NORMAL,
			'O' => \App\Models\Export::SIZE_NUMBER_SHORT,
			'P' => \App\Models\Export::SIZE_COMPLETE_NAME,
			'Q' => \App\Models\Export::SIZE_DATE,
			'R' => \App\Models\Export::SIZE_NORMAL,
			'S' => \App\Models\Export::SIZE_DATE,
			'T' => \App\Models\Export::SIZE_DATE,
			'U' => \App\Models\Export::SIZE_VERY_LARGE,
			'V' => \App\Models\Export::SIZE_VERY_LARGE,
			'W' => \App\Models\Export::SIZE_VERY_LARGE,
			'X' => \App\Models\Export::SIZE_VERY_LARGE,
			'Y' => \App\Models\Export::SIZE_VERY_LARGE,
		];
	}

	public function styles(Worksheet $sheet): array
	{
		return [
			1 => ['font' => ['bold' => true]],
		];
	}
}
