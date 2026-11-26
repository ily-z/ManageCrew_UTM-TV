<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\User;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class TambahStaff extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Anggota Crew';

    protected static ?string $navigationLabel = 'Tambah Staff';

    protected static ?string $title = 'Tambah Staff';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::TAMBAH_STAFF);
    }

    public function mount(): void
    {
        $this->form->fill([
            'role' => UserRole::StaffMuda->value,
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->model(User::class)
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('role')
                    ->label('Peran')
                    ->options(UserRole::class)
                    ->default(UserRole::StaffMuda)
                    ->required(),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('no_induk')
                    ->label('NIM')
                    ->required()
                    ->numeric()
                    ->maxLength(30),
                TextInput::make('email')
                    ->label('Email Kampus')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->rule('regex:/^[^@\s]+@student\.trunojoyo\.ac\.id$/i')
                    ->validationMessages(['regex' => 'Gunakan email kampus dengan akhiran @student.trunojoyo.ac.id.']),
                Select::make('divisi_id')
                    ->label('Divisi')
                    ->relationship('divisiRelasi', 'nama')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('jurusan')
                    ->label('Jurusan')
                    ->required()
                    ->maxLength(255),
                FileUpload::make('foto')
                    ->label('Foto')
                    ->image()
                    ->disk('public')
                    ->directory('profil')
                    ->imageEditor()
                    ->maxSize(2048)
                    ->required(),
                TextInput::make('password')
                    ->label('Kata Sandi (opsional)')
                    ->password()
                    ->revealable()
                    ->nullable()
                    ->helperText('Isi bila staff login ke panel dengan kata sandi. Kosongkan untuk login via Google.'),
            ])
            ->columns(2);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('simpan')
                    ->footer([
                        Actions::make([
                            Action::make('simpan')
                                ->label('Simpan Staff')
                                ->submit('simpan'),
                        ])->fullWidth(),
                    ]),
            ]);
    }

    public function simpan(): void
    {
        $data = $this->form->getState();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $divisi = Division::find($data['divisi_id'] ?? null);

        $user = User::create([
            ...$data,
            'divisi' => $divisi?->nama,
            'status_aktif' => true,
            'email_verified_at' => now(),
        ]);

        Notification::make()
            ->title('Staff berhasil ditambahkan')
            ->body("{$user->name} tersimpan sebagai {$user->role->getLabel()}.")
            ->success()
            ->send();

        $this->form->fill([
            'role' => UserRole::StaffMuda->value,
        ]);
    }

    public function getDefaultTestingSchemaName(): ?string
    {
        return 'form';
    }
}
