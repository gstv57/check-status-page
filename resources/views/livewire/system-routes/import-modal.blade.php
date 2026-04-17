<div>
    <x-crud.modal
        wire:model="show"
        class="max-w-5xl"
        heading="Importar rotas por JSON"
        subheading="Envie um arquivo, confira a leitura e só então salve as rotas no sistema."
    >
        <div class="space-y-6">
            <flux:callout
                variant="warning"
                icon="exclamation-circle"
                heading="Importação segura"
                text="O salvamento sincroniza por nome: cria rotas novas e atualiza paths existentes. Rotas ausentes no arquivo não serão excluídas."
            />

            <div class="grid gap-4 md:grid-cols-2">
                <div class="space-y-2">
                    <flux:heading size="sm">Sistema de destino</flux:heading>
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                        {{ $systemName }}
                    </div>
                </div>

                <div class="space-y-2">
                    <flux:heading size="sm">Arquivo JSON</flux:heading>
                    <label class="flex cursor-pointer items-center rounded-lg border border-dashed border-zinc-300 bg-zinc-50 px-3 py-2 text-sm text-zinc-700 transition hover:border-zinc-400 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:border-zinc-600 dark:hover:bg-zinc-700">
                        <input
                            type="file"
                            class="hidden"
                            accept=".json,application/json,text/json"
                            wire:model="manifest"
                        >

                        <span>{{ $fileName !== '' ? $fileName : 'Selecionar arquivo .json' }}</span>
                    </label>

                    <flux:text>Formato esperado: uma lista com objetos contendo <code>name</code> e <code>path</code>.</flux:text>

                    @error('manifest')
                        <div class="text-sm text-rose-600 dark:text-rose-400">{{ $message }}</div>
                    @enderror

                    <div wire:loading wire:target="manifest" class="text-sm text-zinc-500 dark:text-zinc-400">
                        Carregando arquivo...
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <div class="space-y-1">
                    <flux:heading size="sm">Formato esperado</flux:heading>
                    <flux:subheading>Use um JSON no mesmo padrão do manifesto de rotas, com uma lista de objetos contendo nome e path.</flux:subheading>
                </div>

                <div class="overflow-hidden rounded-xl border border-zinc-200 bg-zinc-950 shadow-sm dark:border-zinc-700">
                    <div class="flex items-center justify-between border-b border-white/10 px-4 py-2 text-xs uppercase tracking-[0.18em] text-zinc-400">
                        <span>Exemplo de payload</span>
                        <span>JSON</span>
                    </div>

                    <pre class="overflow-x-auto px-4 py-4 text-sm leading-6 text-zinc-100"><code>[
  {
    "name": "home.index",
    "path": "/"
  },
  {
    "name": "transparencia.index",
    "path": "/transparencia"
  }
]</code></pre>
                </div>
            </div>

            @if ($inspectionStatus !== '')
                <div
                    class="rounded-xl border px-4 py-4"
                    @class([
                        'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-100' => $inspectionStatus === 'valid',
                        'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-100' => $inspectionStatus === 'invalid',
                    ])
                >
                    <div class="space-y-2">
                        <div class="text-sm font-semibold uppercase tracking-[0.14em]">
                            {{ $inspectionStatus === 'valid' ? 'JSON válido' : 'JSON inválido' }}
                        </div>

                        <div class="text-sm leading-6">
                            {{ $inspectionMessage }}
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button variant="filled" type="button" wire:click="cancel">
                    Cancelar
                </flux:button>

                <flux:button
                    variant="filled"
                    type="button"
                    wire:click="inspect"
                    wire:loading.attr="disabled"
                    wire:target="manifest,inspect"
                >
                    Inspecionar JSON
                </flux:button>

                <flux:button
                    variant="primary"
                    type="button"
                    wire:click="import"
                    :disabled="$inspectionStatus !== 'valid'"
                    wire:loading.attr="disabled"
                    wire:target="import"
                >
                    Salvar rotas
                </flux:button>
            </div>
        </div>
    </x-crud.modal>
</div>
