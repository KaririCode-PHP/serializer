<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Exception\Category;
use KaririCode\Serializer\Attribute\Serialize;
use KaririCode\Serializer\Core\AttributeSerializer;
use KaririCode\Serializer\Core\PropertyType;
use KaririCode\Serializer\Core\SerializedProperties;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Exception\InvalidAttributeException;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\PayloadMismatchException;
use KaririCode\Serializer\Exception\PropertyApplicationException;
use KaririCode\Serializer\Exception\SerializerCode;
use KaririCode\Serializer\Exception\UnencodableDataException;
use KaririCode\Serializer\Tests\Support\Address;
use KaririCode\Serializer\Tests\Support\Customer;
use KaririCode\Serializer\Tests\Support\Draft;
use KaririCode\Serializer\Tests\Support\Duplicate;
use KaririCode\Serializer\Tests\Support\FailedInspection;
use KaririCode\Serializer\Tests\Support\Guarded;
use KaririCode\Serializer\Tests\Support\Money;
use KaririCode\Serializer\Tests\Support\Node;
use KaririCode\Serializer\Tests\Support\Plan;
use KaririCode\Serializer\Tests\Support\ReflectionApplier;
use KaririCode\Serializer\Tests\Support\ReflectionInspector;
use KaririCode\Serializer\Tests\Support\RejectedChange;
use KaririCode\Serializer\Tests\Support\Undeclared;
use KaririCode\Serializer\Tests\Support\Versioned;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

// ── Unit: AttributeSerializerTest ────────────────────────────────────
// Objects by their #[Serialize] properties, payloads into copies.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(AttributeSerializer::class)]
#[CoversClass(SerializedProperties::class)]
#[CoversClass(Serialize::class)]
#[CoversClass(PropertyType::class)]
final class AttributeSerializerTest extends TestCase
{
    private ReflectionInspector $inspector;

    private ReflectionApplier $applier;

    private AttributeSerializer $serializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->inspector = new ReflectionInspector();
        $this->applier = new ReflectionApplier();
        $this->serializer = new AttributeSerializer(engine: new SerializerEngine(), inspector: $this->inspector, applier: $this->applier);
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function groupSelections(): iterable
    {
        yield 'every declared property' => [[], '{"name":"Ana","e-mail":"ana@example.org","plan":"pro","address":{"city":"Crato","zip_code":"63100-000","note":"gate"},"age":30,"previous":[{"city":"Recife","zip_code":"50000-000","note":""}]}'];
        yield 'one group, with the ungrouped' => [['admin'], '{"name":"Ana","e-mail":"ana@example.org","plan":"pro","address":{"city":"Crato","zip_code":"63100-000","note":"gate"},"previous":[{"city":"Recife","zip_code":"50000-000","note":""}]}'];
        yield 'another group' => [['create'], '{"name":"Ana","plan":"pro","address":{"city":"Crato","zip_code":"63100-000"},"age":30,"previous":[{"city":"Recife","zip_code":"50000-000"}]}'];
        yield 'two groups' => [['contact', 'create'], '{"name":"Ana","e-mail":"ana@example.org","plan":"pro","address":{"city":"Crato","zip_code":"63100-000"},"age":30,"previous":[{"city":"Recife","zip_code":"50000-000"}]}'];
        yield 'a group nothing is in' => [['nobody'], '{"name":"Ana","plan":"pro","address":{"city":"Crato","zip_code":"63100-000"},"previous":[{"city":"Recife","zip_code":"50000-000"}]}'];
    }

    /**
     * @param list<string> $groups
     */
    #[Test]
    #[DataProvider('groupSelections')]
    public function declaredPropertiesAreWrittenUnderTheirWireNames(array $groups, string $json): void
    {
        self::assertSame($json, $this->serializer->serialize(self::customer(), 'json', $groups)->payload);
        self::assertSame([Serialize::class], array_unique($this->inspector->inspected));
    }

    #[Test]
    public function theFormatAndItsParametersAreTheCallers(): void
    {
        $xml = $this->serializer->serialize(new Address(city: 'Crato', zip: '1'), 'xml', [], ['root' => 'address'])->payload;
        self::assertSame("<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<address><city>Crato</city><zip_code>1</zip_code><note></note></address>\n", $xml);

        self::assertSame('{"city":"Crato","zip_code":"1","note":""}', $this->serializer->serialize(new Address(city: 'Crato', zip: '1'))->payload);
    }

    #[Test]
    public function aWireNameIsOneProperty(): void
    {
        self::assertSame('{"price":1250}', $this->serializer->serialize(new Versioned(), 'json', ['v1'])->payload);
        self::assertSame('{"price":"R$ 12,50"}', $this->serializer->serialize(new Versioned(), 'json', ['v2'])->payload);

        $this->expectException(InvalidAttributeException::class);
        $this->expectExceptionMessage('[SER_3505] Two properties of "' . str_replace('\\', '\\\\', Versioned::class) . '" are serialized as "price".');

        $this->serializer->serialize(new Versioned(), 'json');
    }

    #[Test]
    #[Group('fail-closed')]
    public function duplicateWireNamesThrow(): void
    {
        $this->expectException(InvalidAttributeException::class);
        $this->expectExceptionMessage('are serialized as "id".');

        $this->serializer->serialize(new Duplicate(), 'json');
    }

    #[Test]
    public function nestedObjectsInListsAreWrittenToo(): void
    {
        $root = new Node();
        $child = new Node();
        $child->label = 'child';
        $root->children = [$child, ['deeper' => [$child]], new Money(amount: 5, currency: 'BRL'), Plan::Free];

        self::assertSame(
            '{"label":"node","next":null,"children":[{"label":"child","next":null,"children":[]},{"deeper":[{"label":"child","next":null,"children":[]}]},{"amount":5,"currency":"BRL"},"free"]}',
            $this->serializer->serialize($root, 'json')->payload,
        );
    }

    #[Test]
    public function aDeepObjectChainWithinTheDepthLimitIsSerialized(): void
    {
        $root = new Node();
        $tail = $root;
        for ($i = 1; $i < 300; ++$i) {
            $tail->next = new Node();
            $tail = $tail->next;
        }

        $expected = str_repeat('{"label":"node","next":', 299)
            . '{"label":"node","next":null,"children":[]}'
            . str_repeat(',"children":[]}', 299);
        self::assertSame($expected, $this->serializer->serialize($root, 'json', [], ['depth' => 301])->payload);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aDeepObjectChainBeyondTheDepthLimitIsRefused(): void
    {
        $root = new Node();
        $tail = $root;
        for ($i = 1; $i < 513; ++$i) {
            $tail->next = new Node();
            $tail = $tail->next;
        }

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('nesting deeper than the depth limit (512)');
        $this->serializer->serialize($root, 'json');
    }

    #[Test]
    public function theDefaultDepthLimitIncludesExactly512Containers(): void
    {
        $root = new Node();
        $tail = $root;
        for ($i = 1; $i < 511; ++$i) {
            $tail->next = new Node();
            $tail = $tail->next;
        }

        $expected = str_repeat('{"label":"node","next":', 510)
            . '{"label":"node","next":null,"children":[]}'
            . str_repeat(',"children":[]}', 510);
        self::assertSame($expected, $this->serializer->serialize($root, 'json')->payload);

        $tail->next = new Node();
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('nesting deeper than the depth limit (512)');
        $this->serializer->serialize($root, 'json');
    }

    #[Test]
    public function depthParameterEndpointsAllowScalarOnlyObjects(): void
    {
        $address = new Address(city: 'Crato', zip: '1');
        $expected = '{"city":"Crato","zip_code":"1","note":""}';

        self::assertSame($expected, $this->serializer->serialize($address, 'json', [], ['depth' => 1])->payload);
        self::assertSame($expected, $this->serializer->serialize($address, 'json', [], ['depth' => 2_147_483_647])->payload);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidDepthParameters(): iterable
    {
        yield 'below minimum' => [0];
        yield 'above maximum' => [2_147_483_648];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidDepthParameters')]
    public function invalidDepthIsRefusedBeforeVisitingAnyProperty(int $depth): void
    {
        try {
            $this->serializer->serialize(new Address(city: 'Crato', zip: '1'), 'json', [], ['depth' => $depth]);
            self::fail('An invalid depth must be rejected.');
        } catch (InvalidFormatException) {
            self::assertSame([], $this->inspector->inspected);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function traversalRefusesTheFirstBranchBeyondTheLimit(): void
    {
        $root = new Node();
        $root->next = new Node();
        $root->next->next = new Node();
        $root->next->next->next = new Node();
        $root->next->next->next->next = new Node();

        try {
            $this->serializer->serialize($root, 'json', [], ['depth' => 2]);
            self::fail('The traversal exceeded the depth limit.');
        } catch (UnencodableDataException $exception) {
            self::assertStringContainsString('nesting deeper than the depth limit (2) at "next.next"', $exception->getMessage());
            self::assertCount(3, $this->inspector->inspected);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function theDepthLimitAlsoAppliesToArraysOfAttributedProperties(): void
    {
        $root = new Node();
        $root->children = [['nested' => []]];
        self::assertSame(
            '{"label":"node","next":null,"children":[{"nested":[]}]}',
            $this->serializer->serialize($root, 'json', [], ['depth' => 4])->payload,
        );

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('nesting deeper than the depth limit (3) at "children.0.nested"');
        $this->serializer->serialize($root, 'json', [], ['depth' => 3]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aCycleOfObjectsIsRefused(): void
    {
        $node = new Node();
        $other = new Node();
        $node->next = $other;
        $other->children = [$node];

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('[SER_3521] The format "json" cannot hold a reference cycle at "next.children.0".');

        $this->serializer->serialize($node, 'json');
    }

    #[Test]
    public function anObjectInsideThatDeclaresNothingGoesToTheEngine(): void
    {
        $node = new Node();
        $node->children = [new Undeclared()];

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('an object of class ' . Undeclared::class . ' (convert it to an array or implement SerializableData) at "children.0"');

        $this->serializer->serialize($node, 'json');
    }

    #[Test]
    public function aNestedObjectWhosePropertiesTheGroupsLeaveOutIsAnEmptyMap(): void
    {
        $node = new Node();
        $node->children = [new Versioned()];

        self::assertSame('{"label":"node","next":null,"children":[[]]}', $this->serializer->serialize($node, 'json', ['v3'])->payload);
    }

    #[Test]
    public function anObjectThatDeclaresNothingIsRefused(): void
    {
        $this->expectException(InvalidAttributeException::class);
        $this->expectExceptionMessage('[SER_3505] "' . str_replace('\\', '\\\\', Undeclared::class) . '" declares no #[Serialize] property, so there is nothing to serialize or set.');

        $this->serializer->serialize(new Undeclared(), 'json');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aPayloadIsWrittenIntoACopyOfTheTarget(): void
    {
        $target = new Customer(name: 'Template', email: 'keep@example.org');
        $copy = $this->serializer->deserialize(
            payload: '{"name":"Bia","plan":"pro","address":{"city":"Juazeiro"},"age":41,"passwordHash":"hacked","unknown":1}',
            target: $target,
            format: 'json',
        );

        self::assertNotSame($target, $copy);
        self::assertSame('Template', $target->name);
        self::assertSame(['Bia', 'keep@example.org', Plan::Pro, 41], [$copy->name, $copy->email, $copy->plan, $copy->age]);
        self::assertSame(['Juazeiro', ''], [$copy->address->city, $copy->address->zip]);
        self::assertNotSame($target->address, $copy->address);
        self::assertSame('never serialized', $copy->passwordHash);
    }

    #[Test]
    public function deepHydrationPreservesTheTargetAndApplierOrder(): void
    {
        $target = new Node();
        $tail = $target;
        for ($i = 1; $i < 512; ++$i) {
            $tail->next = new Node();
            $tail = $tail->next;
        }

        $payload = str_repeat('{"next":', 511) . '{"label":"leaf"}' . str_repeat('}', 511);
        $copy = $this->serializer->deserialize($payload, $target, 'json');
        $original = $target;
        for ($i = 1; $i < 512; ++$i) {
            self::assertNotSame($original, $copy);
            self::assertInstanceOf(Node::class, $original->next);
            self::assertInstanceOf(Node::class, $copy->next);
            $original = $original->next;
            $copy = $copy->next;
        }

        self::assertSame('leaf', $copy->label);
        self::assertSame('node', $original->label);
        self::assertCount(512, $this->applier->applied);
        self::assertSame(['label' => 'leaf'], $this->applier->applied[0]);
        self::assertSame(['next' => $copy], $this->applier->applied[1]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function recursiveHydrationOfTheSameTargetAndPayloadIsRefused(): void
    {
        $target = new Node();
        $target->next = $target;
        $data = [];
        $data['next'] = &$data;

        try {
            $this->serializer->hydrate($data, $target);
            self::fail('The repeated active payload and target must be refused.');
        } catch (PayloadMismatchException $error) {
            self::assertSame('next.next', $error->path);
            self::assertSame(Node::class . '::$next', $error->property);
            self::assertSame('array', $error->givenType);
            self::assertSame([], $this->applier->applied);
            self::assertSame($target, $target->next);
        }
    }

    #[Test]
    public function finiteHydrationOfACyclicTargetRemainsSupported(): void
    {
        $target = new Node();
        $target->next = $target;
        $copy = $this->serializer->hydrate(['next' => ['label' => 'leaf']], $target);

        self::assertNotSame($target, $copy);
        self::assertInstanceOf(Node::class, $copy->next);
        self::assertSame('leaf', $copy->next->label);
        self::assertSame('node', $target->label);
        self::assertSame($target, $target->next);
    }

    #[Test]
    public function distinctReferencedPayloadsCanHydrateTheSameActiveTarget(): void
    {
        $target = new Node();
        $target->next = $target;
        $leaf = ['label' => 'leaf'];
        $middle = ['next' => &$leaf];
        $root = ['next' => &$middle];
        $copy = $this->serializer->hydrate($root, $target);

        self::assertInstanceOf(Node::class, $copy->next);
        self::assertInstanceOf(Node::class, $copy->next->next);
        self::assertSame('leaf', $copy->next->next->label);
        self::assertSame('node', $target->label);
        self::assertSame($target, $target->next);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRepeatedPayloadReferenceAloneDoesNotStopTraversal(): void
    {
        $target = new Node();
        $target->next = new Node();
        $target->next->next = new Node();
        $data = [];
        $data['next'] = &$data;

        try {
            $this->serializer->hydrate($data, $target);
            self::fail('The terminal target cannot accept the nested array.');
        } catch (PayloadMismatchException $error) {
            self::assertSame('next.next.next', $error->path);
            self::assertSame([], $this->applier->applied);
        }
    }

    #[Test]
    public function sharedReferencesAcrossSiblingPropertiesAreNotCycles(): void
    {
        $node = new Node();
        $target = new class ($node) {
            #[Serialize]
            public Node $left;

            #[Serialize]
            public Node $right;

            public function __construct(Node $node)
            {
                $this->left = $node;
                $this->right = $node;
            }
        };
        $shared = ['label' => 'leaf'];
        $data = ['left' => &$shared, 'right' => &$shared];
        $copy = $this->serializer->hydrate($data, $target);

        self::assertSame('leaf', $copy->left->label);
        self::assertSame('leaf', $copy->right->label);
        self::assertNotSame($copy->left, $copy->right);
        self::assertSame('node', $target->left->label);
        self::assertSame($target->left, $target->right);
    }

    #[Test]
    #[Group('fail-closed')]
    public function groupsLimitWhatAPayloadMaySet(): void
    {
        $copy = $this->serializer->deserialize(payload: '{"name":"Bia","e-mail":"x@example.org","age":41}', target: new Customer(), format: 'json', groups: ['create']);

        self::assertSame(['Bia', '', 41], [$copy->name, $copy->email, $copy->age]);
    }

    #[Test]
    public function aTargetWithUninitializedPropertiesIsHydratedWhereThePayloadHasValues(): void
    {
        $draft = $this->serializer->deserialize(payload: '{"count":3,"heading":"Draft 1","views":9,"kind":"x"}', target: new Draft(), format: 'json');

        self::assertSame([3, 'Draft 1', 'draft'], [$draft->count, $draft->title, Draft::$kind]);

        foreach (['address', 'note', 'views'] as $property) {
            self::assertFalse((new ReflectionProperty(Draft::class, $property))->isInitialized($draft), $property);
        }

        self::assertSame([], $this->inspector->inspected, 'the target is read from its class, not inspected');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNestedObjectTheTargetDoesNotHoldYetIsNotBuilt(): void
    {
        $this->expectException(PayloadMismatchException::class);
        $this->expectExceptionMessage('[SER_3523] The value at "address" does not fit "' . str_replace('\\', '\\\\', Draft::class) . '::$address" (array given).');

        $this->serializer->hydrate(['address' => ['city' => 'Crato']], new Draft());
    }

    #[Test]
    public function anObjectToSerializeHasItsDeclaredPropertiesInitialized(): void
    {
        $this->expectException(FailedInspection::class);

        $this->serializer->serialize(new Draft(), 'json');
    }

    #[Test]
    public function theDeclarationsOfATargetAreReadFromItsClass(): void
    {
        $customer = new Customer(name: 'Ana', address: new Address(city: 'Crato'));
        $all = SerializedProperties::of(target: $customer);
        $created = SerializedProperties::of(target: new Draft(), groups: ['create']);

        self::assertTrue($all->declared());
        self::assertSame(['name' => 'name', 'e-mail' => 'email', 'plan' => 'plan', 'address' => 'address', 'age' => 'age', 'previous' => 'previous'], $all->properties());
        self::assertSame('Ana', $all->values()['name']);
        self::assertSame($customer->address, $all->values()['address']);
        self::assertSame(['count' => 'count', 'heading' => 'title', 'address' => 'address'], $created->properties());
        self::assertSame(['count' => null, 'heading' => null, 'address' => null], $created->values());
        self::assertFalse(SerializedProperties::of(target: new Undeclared())->declared());
    }

    #[Test]
    public function aPayloadThatSetsNothingReturnsTheTarget(): void
    {
        $target = new Customer();

        self::assertSame($target, $this->serializer->deserialize('{"unknown":1}', $target, 'json'));
        self::assertSame([], $this->applier->applied);
    }

    #[Test]
    public function eachValueIsWrittenThroughTheApplier(): void
    {
        $this->serializer->hydrate(['name' => 'Bia', 'age' => 41], new Customer());

        self::assertSame([['name' => 'Bia'], ['age' => 41]], $this->applier->applied);
    }

    #[Test]
    public function arraysAreHydratedDirectly(): void
    {
        $copy = $this->serializer->hydrate(['city' => 'Crato', 'zip_code' => '63100-000', 'note' => 'n'], new Address(), ['admin']);

        self::assertSame(['Crato', '63100-000', 'n'], [$copy->city, $copy->zip, $copy->note]);
    }

    #[Test]
    public function textFormatsFitStringProperties(): void
    {
        $copy = $this->serializer->deserialize('<root><city>Crato</city><zip_code>63100-000</zip_code></root>', new Address(), 'xml');

        self::assertSame(['Crato', '63100-000'], [$copy->city, $copy->zip]);
    }

    #[Test]
    public function listsStayArrays(): void
    {
        $copy = $this->serializer->hydrate(['previous' => [['city' => 'Recife']]], new Customer());

        self::assertSame([['city' => 'Recife']], $copy->previous);
    }

    /**
     * @return iterable<string, array{object, array<array-key, mixed>, string, string, string}>
     */
    public static function mismatches(): iterable
    {
        yield 'a numeric string for an int' => [new Customer(), ['age' => '41'], 'age', Customer::class . '::$age', 'string'];
        yield 'an unknown enum value' => [new Customer(), ['plan' => 'gold'], 'plan', Customer::class . '::$plan', 'string'];
        yield 'a nested value' => [new Customer(), ['address' => ['city' => 7]], 'address.city', Address::class . '::$city', 'int'];
        yield 'a scalar for a nested object' => [new Customer(), ['address' => 'Crato'], 'address', Customer::class . '::$address', 'string'];
        yield 'a map where the target holds no object' => [new Node(), ['next' => ['label' => 'x']], 'next', Node::class . '::$next', 'array'];
        yield 'null for a property that refuses it' => [new Customer(), ['name' => null], 'name', Customer::class . '::$name', 'null'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('mismatches')]
    #[Group('fail-closed')]
    public function aValueThatDoesNotFitItsPropertyThrows(object $target, array $data, string $path, string $property, string $type): void
    {
        $this->expectException(PayloadMismatchException::class);
        $this->expectExceptionMessage('[SER_3523] The value at "' . $path . '" does not fit ' . json_encode($property, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . " ({$type} given).");

        $this->serializer->hydrate($data, $target);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRuntimeFailureFromASetHookKeepsItsCause(): void
    {
        try {
            $this->serializer->hydrate(['quantity' => -1], new Guarded());
            self::fail('no exception');
        } catch (PropertyApplicationException $error) {
            self::assertSame('[SER_3524] The property applier failed for "' . str_replace('\\', '\\\\', Guarded::class) . '::$quantity" at "quantity".', $error->getMessage());
            self::assertInstanceOf(RejectedChange::class, $error->getPrevious());
            self::assertInstanceOf(\ValueError::class, $error->getPrevious()->getPrevious());
        }

        self::assertSame(5, $this->serializer->hydrate(['quantity' => 5], new Guarded())->quantity);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anApplierFailureIsNotAClientFault(): void
    {
        $cause = new RejectedChange('private diagnostic');
        $applier = new class ($cause) implements PropertyChangeApplier {
            public function __construct(private readonly RejectedChange $cause) {}

            public function applyChanges(object $object, array $changes): object
            {
                throw $this->cause;
            }
        };
        $serializer = new AttributeSerializer(engine: new SerializerEngine(), inspector: $this->inspector, applier: $applier);
        $target = new Guarded();

        try {
            $serializer->hydrate(['quantity' => 5], $target);
            self::fail('no exception');
        } catch (PropertyApplicationException $error) {
            self::assertSame(SerializerCode::PropertyApplicationFailure, $error->errorCode);
            self::assertSame('quantity', $error->path);
            self::assertSame(Guarded::class . '::$quantity', $error->property);
            self::assertFalse(Category::Runtime->isClientFault());
            self::assertSame(Category::Runtime, Category::of($error));
            self::assertSame($cause, $error->getPrevious());
            self::assertStringNotContainsString('private diagnostic', $error->getMessage());
        }

        self::assertSame(1, $target->quantity);

        try {
            $serializer->hydrate(['quantity' => '5'], $target);
            self::fail('no exception');
        } catch (PayloadMismatchException $error) {
            self::assertSame(Category::Validation, Category::of($error));
            self::assertTrue(Category::Validation->isClientFault());
            self::assertNull($error->getPrevious());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aDomainValidationExceptionFromASetHookPropagatesUnchanged(): void
    {
        $cause = PayloadMismatchException::doesNotFit('quantity', 'Dto::$quantity', 'int');
        $target = new class ($cause) {
            public function __construct(private readonly PayloadMismatchException $cause) {}

            #[Serialize]
            public int $quantity = 1 {
                set {
                    $this->quantity = $value < 5 ? $value : throw $this->cause;
                }
            }
        };

        try {
            $this->serializer->hydrate(['quantity' => 5], $target);
            self::fail('no exception');
        } catch (PayloadMismatchException $error) {
            self::assertSame($cause, $error);
            self::assertSame(Category::Validation, Category::of($error));
        }

        self::assertSame(1, $target->quantity);
    }

    #[Test]
    public function aTargetThatDeclaresNothingIsRefused(): void
    {
        $this->expectException(InvalidAttributeException::class);

        $this->serializer->deserialize('{}', new Undeclared(), 'json');
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>}>
     */
    public static function invalidAttributes(): iterable
    {
        yield 'a group that is empty' => [['groups' => ['']]];
        yield 'a group that is not a string' => [['groups' => [1]]];
        yield 'groups that are not a list' => [['groups' => ['a' => 'x']]];
        yield 'an empty name' => [['name' => '']];
    }

    /**
     * @param array{name?: string, groups?: array<array-key, mixed>} $arguments
     */
    #[Test]
    #[DataProvider('invalidAttributes')]
    public function theAttributeChecksWhatItIsGiven(array $arguments): void
    {
        $this->expectException(InvalidAttributeException::class);

        new Serialize(...$arguments);
    }

    #[Test]
    public function theAttributeKeepsItsNameAndGroups(): void
    {
        $attribute = new Serialize(name: 'e-mail', groups: ['admin', 'contact']);

        self::assertSame(['e-mail', ['admin', 'contact']], [$attribute->name, $attribute->groups]);
        self::assertSame([null, []], [(new Serialize())->name, (new Serialize())->groups]);
    }

    #[Test]
    public function theCollectorIgnoresOtherAttributes(): void
    {
        $properties = new SerializedProperties(class: 'X');
        $properties->handleAttribute('a', new \stdClass(), 1);

        self::assertFalse($properties->declared());
        self::assertSame([[], []], [$properties->values(), $properties->properties()]);

        $properties->handleAttribute('b', new Serialize(name: 'bee'), 2);
        self::assertTrue($properties->declared());
        self::assertSame([['bee' => 2], ['bee' => 'b']], [$properties->values(), $properties->properties()]);
    }

    private static function customer(): Customer
    {
        return new Customer(
            name: 'Ana',
            email: 'ana@example.org',
            plan: Plan::Pro,
            address: new Address(city: 'Crato', zip: '63100-000', note: 'gate'),
            age: 30,
            previous: [new Address(city: 'Recife', zip: '50000-000')],
        );
    }
}
