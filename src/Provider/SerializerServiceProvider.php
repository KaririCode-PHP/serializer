<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Provider;

use Closure;
use KaririCode\Contract\DI\BindableContainer;
use KaririCode\Contract\DI\ServiceProvider;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Serializer\Configuration\SerializerConfiguration;
use KaririCode\Serializer\Contract\EncoderRegistry;
use KaririCode\Serializer\Core\AttributeSerializer;
use KaririCode\Serializer\Core\InMemoryEncoderRegistry;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Exception\ConfigurationException;

// ── Provider: SerializerServiceProvider ──────────────────────────────
// Registers the serializer in a kariricode/contract container.
// ─────────────────────────────────────────────────────────────────────

/**
 * Binds, as singletons, the encoder registry with the four built-in
 * formats, the engine and the AttributeSerializer. The
 * AttributeSerializer takes the PropertyInspector and the
 * PropertyChangeApplier the container holds, so bind them
 * (kariricode/property-inspector's implementations) before resolving it.
 *
 * Preconditions: services are resolved after register(); a binding that
 * resolves to the wrong type throws ConfigurationException.
 *
 * Thread-safety: immutable; the container owns the instances.
 *
 * Side effects: register() adds bindings to the container.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Provider\SerializerServiceProvider;
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Tests\Support\MemoryContainer;
 * // The test fixture implements the official BindableContainer contract.
 * $container = new MemoryContainer();
 * (new SerializerServiceProvider())->register($container);
 * $engine = $container->get(SerializerEngine::class);
 * assert($engine instanceof SerializerEngine);
 * assert($engine->serialize(['id' => 7], 'json')->payload === '{"id":7}');
 * ```
 *
 * References: kariricode/contract DI\ServiceProvider; ADR-006.
 *
 * @api
 */
final readonly class SerializerServiceProvider implements ServiceProvider
{
    public function __construct(
        private SerializerConfiguration $configuration = new SerializerConfiguration(),
        private ?Closure $observer = null,
    ) {}

    #[\Override]
    public function register(BindableContainer $container): void
    {
        $container->bind(abstract: EncoderRegistry::class, concrete: static fn(): EncoderRegistry => InMemoryEncoderRegistry::withDefaults(), singleton: true);
        $container->bind(abstract: SerializerEngine::class, concrete: fn(): SerializerEngine => new SerializerEngine(
            registry: self::service($container, EncoderRegistry::class),
            configuration: $this->configuration,
            observer: $this->observer,
        ), singleton: true);
        $container->bind(abstract: AttributeSerializer::class, concrete: static fn(): AttributeSerializer => new AttributeSerializer(
            engine: self::service($container, SerializerEngine::class),
            inspector: self::service($container, PropertyInspector::class),
            applier: self::service($container, PropertyChangeApplier::class),
        ), singleton: true);
    }

    #[\Override]
    public function boot(): void {}

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(BindableContainer $container, string $id): object
    {
        /** @var mixed $service Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $service = $container->get($id);

        return $service instanceof $id ? $service : throw ConfigurationException::invalidBinding(id: $id, type: get_debug_type($service));
    }
}
