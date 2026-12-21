<?php

namespace App\Filament\Resources\Locations\Schemas;

use App\Filament\Concerns\LocationAssignmentFields;
use App\Support\MapsLink;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class LocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الموقع')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->relationship('company', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->default(fn (): ?int => self::defaultCompanyId())
                            ->disabled(fn (): bool => ! self::shouldShowCompanySelect())
                            ->dehydrated()
                            ->required(),

                        TextInput::make('name')
                            ->label('اسم الموقع')
                            ->placeholder('الفرع الرئيسي')
                            ->maxLength(120)
                            ->required(),

                        Hidden::make('maps_link_note')
                            ->dehydrated(false),

                        TextInput::make('maps_link')
                            ->label('رابط الخريطة أو الإحداثيات')
                            ->placeholder('الصق رابط جوجل ماب، أو اكتب 31.20012, 29.91874')
                            ->live()
                            ->afterStateUpdated(function (callable $set, $state): void {
                                self::applyLinkToState((string) $state, $set);
                            })
                            ->helperText(fn (callable $get) => filled($get('maps_link_note'))
                                ? new HtmlString((string) $get('maps_link_note'))
                                : 'الصق رابط جوجل ماب أو آبل ماب أو الإحداثيات، وهنستخرج خط العرض وخط الطول تلقائياً.')
                            ->dehydrated(false)
                            ->columnSpanFull(),

                        TextInput::make('latitude')
                            ->label('خط العرض (Latitude)')
                            ->numeric()
                            ->step('any')
                            ->minValue(-90)
                            ->maxValue(90)
                            ->required(fn (callable $get): bool => blank($get('maps_link'))),

                        TextInput::make('longitude')
                            ->label('خط الطول (Longitude)')
                            ->numeric()
                            ->step('any')
                            ->minValue(-180)
                            ->maxValue(180)
                            ->required(fn (callable $get): bool => blank($get('maps_link'))),

                        TextInput::make('radius_meters')
                            ->label('نطاق الموقع (متر)')
                            ->numeric()
                            ->minValue(20)
                            ->maxValue(5000)
                            ->default(150)
                            ->suffix('متر')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('نشط')
                            ->default(true),

                        Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                LocationAssignmentFields::employeeSection(fn (callable $get): int => (int) $get('company_id')),
            ])
            ->columns(2);
    }

    /**
     * تحليل الرابط لحظة لصقه وتعبئة الإحداثيات، مع رسالة عربية واضحة لو فشل.
     */
    public static function applyLinkToState(string $link, callable $set): void
    {
        $link = trim($link);

        if ($link === '') {
            $set('maps_link_note', null);

            return;
        }

        $coordinates = MapsLink::parse($link);

        if ($coordinates === null && MapsLink::isShortLink($link)) {
            $coordinates = MapsLink::resolve($link);
        }

        if ($coordinates === null) {
            $set('maps_link_note', self::note(MapsLink::failureMessage($link), false));

            return;
        }

        $set('latitude', $coordinates['latitude']);
        $set('longitude', $coordinates['longitude']);
        $set('maps_link_note', self::note(MapsLink::successMessage($coordinates['latitude'], $coordinates['longitude']), true));
    }

    protected static function note(string $message, bool $success): string
    {
        $color = $success ? '#15803d' : '#b91c1c';

        return '<span style="color:' . $color . ';font-weight:600">' . e($message) . '</span>';
    }

    /**
     * احتياطي وقت الحفظ: لو المستخدم لصق الرابط وضغط حفظ على طول.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyMapLink(array $data): array
    {
        $link = $data['maps_link'] ?? null;

        unset($data['maps_link']);

        if (blank($link)) {
            return $data;
        }

        $parsed = MapsLink::resolve((string) $link);

        if ($parsed !== null) {
            $data['latitude'] = $parsed['latitude'];
            $data['longitude'] = $parsed['longitude'];

            return $data;
        }

        if (blank($data['latitude'] ?? null) || blank($data['longitude'] ?? null)) {
            throw ValidationException::withMessages([
                'data.maps_link' => MapsLink::failureMessage((string) $link),
            ]);
        }

        return $data;
    }

    protected static function shouldShowCompanySelect(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return true;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        return count($user->activeCompanyIds()) !== 1;
    }

    protected static function defaultCompanyId(): ?int
    {
        $user = auth()->user();

        if (! $user || $user->hasRole('super_admin')) {
            return null;
        }

        $companyIds = $user->activeCompanyIds();

        return count($companyIds) === 1 ? (int) $companyIds[0] : null;
    }
}
