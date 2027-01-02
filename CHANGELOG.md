# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- Compat `uuid2()` validates the DCE local identifier before invoking a custom time generator, so rejected identifiers cannot consume generator state or be masked by a generator failure.
- Native UUID comparison and name-based factories now accept UUIDs returned
  by reference from a compatible `getCore()` accessor, with the same priority
  over string conversion as ordinary returns. `uuid7()` and `fromDateTime()`
  also accept reference returns from DateTime subclass timestamp and microsecond
  methods; invalid values and thrown exceptions retain their existing checks.

- Compat facade methods `uuid7()`, `uuid8()` and `fromHexadecimal()` now throw the existing unsupported-operation exception when a replacement factory declares an inaccessible optional method without a callable magic fallback, instead of a PHP visibility error. Callable factory methods and magic dispatch remain unchanged.

- All four native UUIDv4/v7 batch generators stop at a pending deferred memory-limit error, finalize partially filled arrays, and allow request shutdown rather than continuing until the hard memory limit aborts the process.

### Performance

- Compat UUIDv6 generation with a custom time generator constructs the reordered v6 bytes without an intermediate UUIDv1 object and core. Generating and formatting 262,144 synthetic event UUIDs from a buffered 1,024-entry time provider took 339.86 ms instead of 432.10 ms (median CPU time across nine randomized pairs; median paired reduction 22.6%, PHP 8.4.28 with OPcache, AMD EPYC 9V74 Linux x86-64). The default generator, existing UUIDv1-to-v6 conversion, provider arguments, validation and UUID bytes are unchanged.

- Compat `Uuid::fromString()`, `fromBytes()`, `fromInteger()` and `fromHexadecimal()` clone the cached wrapper of a version 1 to 8 UUID in place when no factory is installed. Importing 1,000 UUIDv7 values took 133 ns instead of 154 ns per call with `fromString()`, 123 ns instead of 148 ns with `fromBytes()`, 136 ns instead of 162 ns with `fromInteger()` and 129 ns instead of 153 ns with `fromHexadecimal()` (median of 15 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.30GHz). Imports through an installed factory, and returned values, are unchanged.

- On 64-bit PHP, compat UUIDv7 generation with a custom random provider and an exact built-in DateTime/DateTimeImmutable (or a null timestamp using the live clock) formats epoch milliseconds in one call and packs the validated 48-bit integer directly. Generating and formatting 65,536 synthetic shipment UUIDs using preconstructed built-in dates took 79.24 ms instead of 115.40 ms of CPU time (31.3% less); live-clock generation took 86.96 ms instead of 124.74 ms (30.3% less), medians of nine alternating process pairs, PHP 8.4.28, AMD EPYC 9V74 Linux x86-64. Integer inputs, subclasses, 32-bit PHP and the default-generator path are unchanged; UUID bytes for identical timestamp/random input and errors are unchanged.

- Compat UUIDv7 generation with a custom random provider stamps the three version/variant/random-prefix bytes in a local copy-on-write string and prepends the validated timestamp, avoiding a seven-byte PHP loop. Generating and formatting 65,536 shipment-style UUIDs through the configured facade with explicit integer milliseconds and a buffered random-byte provider took 52.15 ms instead of 61.06 ms (14.6% less CPU time, medians of seven alternating process pairs, PHP 8.4.28, AMD EPYC 9V74 Linux x86-64). Supplied random bytes, provider-owned buffers, UUID values for identical inputs and the default-generator path are unchanged.

## [0.11.0] - 2026-12-28

### Added
- A `SHA-1 (v5)` row in `phpinfo()` names the SHA-1 implementation `uuid_v5()` uses: `SHA-NI`, `ARMv8 SHA-1`, or `software` with the reason hardware SHA-1 is not in use.

### Changed
- Compat `TimestampFirstCombCodec::decode()`, and `UuidFactory::fromString()` under it, take the same string forms as the default `StringCodec`, including the `urn:`, `uuid:` and `urn:uuid:` prefixes and braces `ramsey/uuid` accepts. Before, only bare 8-4-4-4-12 and 32-digit text decoded.
- Compat `Uuid::uuid2()`, `fromInteger()`, `fromHexadecimal()`, `fromDateTime()` and `unserialize()` of a compat UUID no longer create the default `UuidFactory`, which sent later `Uuid` calls through it. After one restored UUID, `Uuid::fromString()` took 157 ns instead of 238 ns, `uuid7()` 173 ns instead of 217 ns, and `isValid()` 30 ns instead of 68 ns (loops of 4,096 calls, median of 9 processes, PHP 8.4.29 with OPcache, Intel Xeon @ 2.10GHz Linux x86-64). Calling `getFactory()` still creates and installs it. Restoring a compat UUIDv7 with `unserialize()` took 392 ns instead of 472 ns, and `Uuid::fromInteger()` 197 ns instead of 261 ns, `fromHexadecimal()` 162 ns instead of 220 ns, `uuid2()` 234 ns instead of 317 ns, and `fromDateTime()` 216 ns instead of 298 ns, with no factory set (same loops and machine).
- Faster UUID formatting, parsing, and validation (SSSE3 and AArch64 NEON), `uuid_v3()`/`uuid_v5()` hashing (hardware SHA-1 when the CPU has it), batch generation, and compat-layer object creation. Output is unchanged.
- Native and compat `getInteger()` convert UUID bytes to decimal nine digits at a time. Decimal output is unchanged.
- Native `getInteger()` and `toInteger()`, which compat `getInteger()` reads, divide values at or above 2^64 by 10^19 in 128-bit arithmetic on x86-64 GCC and Clang builds instead of dividing 32-bit limbs nine digits at a time. Calling `getInteger()` on 256 random UUIDv4s took 57 ns instead of 85 ns per call (33% less time, median of 5 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.30GHz). Other builds keep the limb loop; output is unchanged.
- On x86-64 GCC/Clang, `Uuid::getInteger()` writes the leading decimal group in digit pairs when it fits in 64 bits. Exporting 4,096 imported UUIDv7 IDs as decimal strings took 0.273 ms instead of 0.309 ms on PHP 8.4.28 and AMD EPYC 9V74 Linux x86-64. Decimal strings and other architectures are unchanged.
- Native and compat `fromInteger()` load canonical decimal UUIDs nine digits at a time. Importing 8,192 decimal UUID keys took about 1.0 ms instead of 3.2–3.3 ms native, and 6.2 ms instead of 8.3–8.5 ms compat. Accepted inputs and UUID bytes are unchanged.
- On x86-64 GCC/Clang, native UUID decimal imports use validated 19-digit groups and 128-bit multiply-adds, writing the two 64-bit halves in network order. Importing 8,192 synthetic shipment UUIDv7 decimal keys and exporting their bytes over 800 repetitions took 670.09 ms instead of 928.94 ms (median CPU time of nine randomized pairs, PHP 8.4.28, AMD EPYC 9V74 Linux x86-64; median paired reduction 27.3%). Other targets retain the portable parser; accepted inputs, errors and UUID bytes are unchanged.
- Native `Uuid::getFields()` reuses field-name keys when the extension loads at PHP startup. Keeping 8,192 field arrays took 0.70 ms instead of 1.21 ms and used 4,919,352 instead of 7,016,504 bytes of incremental peak PHP memory (PHP 8.4.28, Linux x86-64 AMD EPYC 9V74). Output is unchanged.
- Native `getDateTime()` and `getTimestampMillis()` share timestamp-field decoding for UUIDv1, v2, v6, and v7. Rounding and returned values are unchanged.
- `getDateTime()` builds its `DateTimeImmutable` directly: PHP 8.1–8.3 no longer call `createFromFormat()` from userland or parse a formatted timestamp, and 8.4 and later no longer call ext/date's timestamp constructor. `getDateTime()` on 1,024 v7 UUIDs took 40 ns instead of 381 ns per call on PHP 8.3.6 with OPcache and 41 ns instead of 78 ns on PHP 8.4.29 without it (median of 15 processes, Linux x86-64 Intel Xeon @ 2.30GHz). Dropping the userland `createFromFormat()` call alone took reading a v1 or v7 UUID on PHP 8.1–8.3 from 540 ns to 378 ns (median of 31 runs, PHP 8.3, x86-64 Intel Xeon @ 2.30GHz). Returned dates are unchanged.
- `Uuid::uuid7()` and `Uuid::fromDateTime()` read a `DateTime` or `DateTimeImmutable` subclass directly when it inherits both `getTimestamp()` and `format()`. `uuid7()` took 83 ns instead of 344 ns for such a subclass, and 441 ns instead of 525 ns for `CarbonImmutable` 3.10.3, which overrides `format()` (median of 15 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.10GHz). Overrides are still called.
- A configured default compat factory parses strings without dispatching through `StringCodec`. Parsing 8,192 synthetic UUIDv7 keys repeatedly took 613 ns instead of 731 ns per call (median CPU time of 15 alternating process pairs, PHP 8.5.13 with OPcache, Linux x86-64 Intel Core i9-13950HX). Subclasses and custom codecs retain their dispatch paths; accepted inputs and returned values are unchanged.
- Compat `Uuid::fromString()` and `fromBytes()` find the cached wrapper of a version 1 to 8 UUID with one array lookup. Importing 8,192 UUIDv7 strings through `Uuid::fromString()` took 146 ns instead of 177 ns per UUID (median of 31 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.30GHz). The nil, max and nonstandard UUIDs take about 10 ns longer; results are unchanged.
- Compat `Uuid::fromHexadecimal()` skips method lookup for built-in factory instances and subclasses. Importing and formatting 4,096 hexadecimal UUIDs took 1.39 ms instead of 1.66 ms (PHP 8.4.28, AMD EPYC 9V74 Linux x86-64). Custom factories, codecs, and UUID bytes are unchanged.
- Compat codecs and identity resolution reuse successful `getCore()` method-contract checks for repeated third-party UUID classes. Exporting 8,192 adapted UUIDv7 keys through `StringCodec::encodeBinary()` took 3.06 ms instead of 8.17 ms (median of 17 pairs, PHP 8.4.28, AMD EPYC 9V74 Linux x86-64). Native wrappers and wrappers without a compatible accessor showed no clear change; the accessor result is still checked on every call.
- Compat `Rfc4122\Validator` checks the version and variant nibbles by membership after native strict shape validation. Validating 8,192 canonical UUIDv7 shipment keys through the configured compat facade took 1.68 ms instead of 2.25 ms (median of 15 alternating process pairs, PHP 8.4.28, AMD EPYC 9V74 Linux x86-64). Wrapped, nil, max, and rejected inputs retain their validation results.
- Faster compat UUIDv7 generation on 64-bit PHP with a custom random generator and built-in `DateTime` or `DateTimeImmutable` inputs.
- On 64-bit PHP, compat UUIDv7 generation with a custom random generator and an explicit integer millisecond timestamp packs the validated timestamp directly into six bytes. Generating and formatting 65,536 shipment-style IDs with a buffered random-byte provider took 86.21 ms instead of 102.97 ms (median CPU time of 21 paired processes, PHP 8.4.28, Linux x86-64 AMD EPYC 9V74). DateTime, live-clock, 32-bit and default-generator paths are unchanged; UUID bytes are unchanged for identical supplied randomness.
- Compat `Type\Integer` formats native PHP integers directly, without validating their decimal spelling. Constructing 8,192 signed integer values and reading their decimal strings took 1.28 ms instead of 2.76 ms (PHP 8.4.28, AMD EPYC 9V74 Linux x86-64). String, float and Stringable inputs are unchanged.
- Compat `Type\Integer` stores a canonical decimal string (digits with no leading zero, or `0`) as given, as `getInteger()` passes for every UUID. Compat `getInteger()` took 246 ns instead of 290 ns, and 103 ns instead of 137 ns for the nil UUID (median of 21 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.30GHz). Signed or zero-padded strings take the existing path; output is unchanged.
- On PHP 8.3 and older, compat `Type\Hexadecimal` and `Type\Integer` check their digits with `ltrim()` and a range mask instead of `strspn()`, which there compares each byte with each allowed byte in turn. Compat `getHex()` on 256 random UUIDv4s took 122 ns instead of 418 ns, and `getInteger()` 176 ns instead of 456 ns (median of 11 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.30GHz). PHP 8.4 and later keep `strspn()`; accepted values are unchanged.
- Compat `Type\Hexadecimal` skips the `0x` check and lowercasing for input that is already lowercase hex, as `getHex()` and the field getters pass. `getHex()` took 214 ns instead of 246 ns, `getFields()->getNode()` 178 ns instead of 213 ns and `getClockSeq()` 144 ns instead of 196 ns (median of 7 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.30GHz). Output is unchanged.
- Compat RFC and nonstandard field objects format `getClockSeq()` directly from the two sequence bytes. Importing 8,192 UUIDv1 strings and reading their clock sequences took 6.75 ms instead of 7.76 ms (PHP 8.4.28, AMD EPYC 9V74 Linux x86-64); four-digit output and the RFC max UUID exception are unchanged.
- `getBytes()` of the built-in compat UUID classes under a codec reads the core directly instead of through `getVersion()` and `getCore()`. It took 227 ns instead of 316 ns with `OrderedTimeCodec`, 194 ns instead of 255 ns with `TimestampFirstCombCodec` and 239 ns instead of 342 ns with `GuidStringCodec` (1,000 UUIDs, median of 9 processes, PHP 8.3.6 with OPcache, Linux x86-64 Intel Xeon @ 2.60GHz). Output is unchanged.
- Compat `Uuid::fromBytes()` skips the codec once a default `UuidFactory` is installed, as `fromString()` does: 272 ns instead of 316 ns (same setup as above). Factories with another codec, and `UuidFactory` subclasses, keep their path.
- Compat UUIDv1/v6 conversion formats the source bytes once and assembles timestamp fields directly. On 1,024 event UUIDs, v1 to v6 took 0.398 ms instead of 0.455 ms and v6 to v1 took 0.378 ms instead of 0.449 ms (PHP 8.4.28, AMD EPYC 9V74 Linux x86-64). UUID bytes are unchanged.
- Compat `OrderedTimeCodec` copies whole UUIDv1 binary time fields instead of individual bytes. Decoding and re-encoding 8,192 ordered keys through `UuidFactory` took 6.74 ms instead of 8.05 ms on PHP 8.4, AMD EPYC 9V74 x86-64 Linux. Binary order is unchanged.

### Fixed
- On 32-bit PHP, `Uuid::uuid7()` and `Uuid::fromDateTime()` accept a `DateTime` subclass past 2038 or before 1901 when it inherits both `getTimestamp()` and `format()`, as they do the built-in classes. Before, it threw "Epoch doesn't fit in a PHP integer". Compat `uuid7()` with a custom random generator still throws.
- On PHP 8.1 to 8.3, `getDateTime()` no longer overwrites what `DateTimeImmutable::getLastErrors()` and `DateTime::getLastErrors()` report about the last date the caller parsed. PHP 8.4 and later did so only on 32-bit builds, for dates past the integer range.
- Compat `AbstractUuid` no longer has the public static helpers (`wrapCore()`, `mintV1()` to `mintV8()`, `mintFromDateTime()`) that the faster object creation added, so a subclass that declares a method with one of those names and a different signature loads again. Its public and protected methods match 0.10.0.

## [0.10.0] - 2026-11-20

### Added
- Prebuilt PHP 8.6 binaries for Windows, Linux glibc `x86_64`/`arm64`, and macOS `arm64`.
- An advisory CI job builds and tests against php-src master (PHP 8.7-dev) weekly and on every push and PR, without blocking merges. A failing weekly run opens a tracking issue, and the issue closes once a later run passes.

### Fixed
- The compat `UuidFactory::uuid2()` no longer raises a precision-loss notice on 32-bit PHP 8.6 when the local identifier is a decimal string above 2147483647.

## [0.9.0] - 2026-11-17

### Added
- `uuid_is_valid()` and `Uuid::isValid()` take an optional `$strict` argument. With `true`, they accept only the forms `ramsey/uuid`'s `GenericValidator` accepts: the 8-4-4-4-12 form, optionally after `urn:`, `uuid:`, or `urn:uuid:` (case-insensitive), optionally inside one pair of braces. Bare 32-digit hex, a prefix inside the braces, and nested braces are rejected. Without it, the tolerant set is unchanged.
- `Uuid::fromHexadecimal()` takes an optional `$pad` argument. With `true`, it accepts 1 to 32 hex digits and fills the rest with zeros on the left, so `fromHexadecimal('ff', true)->getInteger()` returns `'255'`. Without it, exactly 32 digits are still required.
- Compat `Rfc4122\Validator`, matching `ramsey/uuid` 4.10's: it requires version 1-8 and the RFC variant, and accepts the nil and max UUIDs.

### Changed
- The compat validators now accept exactly what `ramsey/uuid` 4.10's validators accept. `GenericValidator`, and so the compat `Uuid::isValid()`, no longer checks the version or variant, so it now accepts non-RFC variants, unassigned versions, and the max UUID. Both validators now reject a prefix inside the braces (`{urn:uuid:…}`) and nested braces (`{{…}}`), which they accepted before. The exact `GenericValidator` class checks through `uuid_is_valid($uuid, true)`; subclasses keep the `stripWrappers()` and `isCanonicalShape()` hooks, which now follow the same rules. `NonstandardValidator` accepts the same strings as `GenericValidator` and is deprecated.
- The parser, `isValid()`, and `uuid_is_valid()` accept a `urn:` or `uuid:` prefix on its own, as `ramsey/uuid` 4.10 does, in addition to `urn:uuid:`. The prefixes are case-insensitive and may come before or inside braces. A string takes one prefix at most, so `uuid:urn:…`, `urn:urn:…`, and `urn:uuid:urn:uuid:…` are rejected; the parser accepted the last of these before.
- `getDateTime()` on v1, v2, and v6 UUIDs, in the core and the compat layer, now rounds the 100 ns timestamp to the nearest microsecond, with halves rounded up, instead of truncating it, matching `ramsey/uuid` 4.10. For example, `1381400a-1dd2-11b2-8000-010203040506` and `13814009-1dd2-11b2-8000-010203040506` both return `1970-01-01 00:00:00.000001`, where the second returned `.000000` before, and a time less than 0.5 µs before a second boundary now rounds up to that second. Seconds before the Unix epoch still round down, so microseconds are never negative. `getTimestampMillis()` is unchanged: it still returns floor milliseconds, so near a millisecond boundary it can be 1 ms less than `getDateTime()`.

## [0.8.2] - 2026-10-26

### Fixed
- Fixed `uuid2()` emitting duplicate UUIDs when both node and clock sequence are supplied and the clock stalls or moves backward; the visible 28-bit timestamp portion advances instead, and default arguments keep their existing behavior.

## [0.8.1] - 2026-10-13

### Changed
- Compat canonical string codecs reuse the resolved native UUID's cached text, avoiding a bytes copy and redundant formatting on repeated encoding; COMB layouts and foreign UUID resolution are unchanged.
- Compat RFC and nonstandard fields assemble timestamps from a single hexadecimal conversion, avoiding repeated conversions without retaining an additional cache.
- Skip redundant wrapper stripping for canonical-length inputs in the compat nonstandard validator; accepted UUID forms and wrapper handling are unchanged.
- Compat string codecs reuse the native UUID formatter instead of allocating hexadecimal substrings and concatenating them in PHP; canonical and COMB string layouts and invalid-length errors are unchanged.

### Fixed
- Live-clock v1 and v6 generation advances a shared per-process timestamp (per thread under ZTS) when the clock stalls or moves backward, preventing repeated UUIDs with a fixed node and clock sequence. Supplied fields and explicit `fromDateTime()` timestamps are preserved; fixed values still require coordination across processes, threads, forks, and restarts.
- Native `equals()`, `compareTo()`, `uuid3()`, and `uuid5()` resolve foreign UUID identity from its string form instead of assuming `getBytes()` uses network order. Compatible `getCore()` wrappers retain their native identity regardless of presentation codec.
- Native `uuid3()` and `uuid5()` declare `object|string` namespaces in the stub and generated arginfo, matching their object resolution protocol. Scalar inputs follow ordinary weak string coercion and strict-mode `TypeError` rules.
- UUIDv7 same-key and regressed-clock calls use fresh random increments from `1..2^24` inclusive instead of predictable `+1` steps, for both single and batch generation. Process/thread-local monotonic ordering is preserved.
- Compat `uuid3()` and `uuid5()` parse string namespaces independently of the output codec, so COMB codecs and `getCodec()` overrides no longer change the hashed namespace. Subclasses that inherit `fromString()` get the same behavior; explicit `fromString()` overrides retain their parsing path.
- Documented the generation-state boundaries, namespace resolution, API types, and compatibility differences; marked earlier generation benchmarks as historical.
- Compat UUID restoration retains the previous identity and presentation if the active factory's codec lookup throws.
- Compat GUID unserialization supports third-party `UuidFactoryInterface` implementations without the optional concrete `wrap()` method, preserving the serialized network-order identity.
- Explicitly reconstructing a compat UUID wrapper with the default codec clears its previous custom presentation codec, matching construction of a fresh wrapper.
- Compat `uuid3()` and `uuid5()` accept string namespaces decoded by explicit factory parsing overrides into third-party `UuidInterface` objects without a compatible `getCore()` method, using the same resolver as object namespaces.
- Compat RFC and nonstandard `Fields` objects retain their previous valid bytes when an explicit constructor or unserialization call rejects invalid input, instead of keeping the rejected bytes.

## [0.8.0] - 2026-09-28

### Changed
- On CPUs with AES instructions (x86/x86-64 AES-NI, ARMv8 Crypto Extensions), the per-thread CSPRNG buffer is refilled by a userspace AES-256-CTR generator with fast key erasure (a new key after every 8 KiB) that mixes in fresh OS CSPRNG output every 64 KiB, instead of a `getrandom()` call per 8 KiB. `fast_uuid_random_bytes()` requests larger than the buffer stream from the same generator. The implementation must pass a FIPS-197 known-answer test at startup; otherwise, and on CPUs without AES, the previous OS-refill path stays in use. On a Neoverse-N1, `uuid_v4()` drops from 76 to 42 ns and `uuid_v4_bin_batch(100)` from 61 to 27 ns per UUID. phpinfo's `CSPRNG` row reports the active backend or the fallback reason. `-DFU_DISABLE_AES` forces the OS-refill path, as do `-DFU_DISABLE_SSSE3` and `-DFU_DISABLE_NEON`. Clones of one VM snapshot can now repeat up to 64 KiB of generator output per thread, up from 8 KiB; the next reseed separates them only if the guest kernel reseeds its own CSPRNG on restore.
- On PHP 8.4 and later, every procedural function (`uuid_v1()` through `uuid_v8()`, the `_bin` and `_batch` forms, `uuid_v7_at()`, `uuid_to_bin()`, `uuid_from_bin()`, `uuid_is_valid()`, `fast_uuid_random_bytes()`) compiles as a frameless internal call, which skips the call-frame setup. On a Neoverse-N1 that saves 3–20% per call, for example `uuid_is_valid()` 36.8 → 30.8 ns and `uuid_to_bin()` 46.4 → 40.0 ns. Argument coercion, `strict_types`, deprecations, and error messages match the regular call path. A `dl()`-loaded copy runs without frameless calls, because PHP never unregisters them; load the extension with `extension=` to get the speedup. With opcache's file cache, the system id now includes the extension's frameless handler slots, so a cache written with a different extension set is not reused.
- The batch functions fill their result arrays in place (`ZEND_HASH_FILL_PACKED`) instead of appending element by element: `uuid_v7_bin_batch()` 25.9 → 16.6 ns per UUID and `uuid_v7_batch()` 28.1 → 23.0 ns per UUID on a Neoverse-N1.
- `equals()`, `compareTo()`, `uuid3()`, and `uuid5()` call a compat or foreign UUID object's `getCore()` / `getBytes()` directly instead of looking the method up again by name, and resolve named return types with a class-table lookup instead of scanning every loaded class. `equals()` against a compat object drops from 198 to 113 ns, and against an object whose `getCore()` declares an interface return type from 1,173 to 132 ns.
- Factories allocate the `FastUuid\Uuid` object directly instead of going through `object_init_ex()`, 5–8% faster for `uuid4()`, `fromString()`, and `fromBytes()`.
- `fast_uuid_random_bytes()` requests of 4,097 to 8,191 bytes now come from the userspace generator instead of the OS CSPRNG.
- Compat hot paths skip userland hops that cannot change the result: `coreFrom()` reads the in-tree wrappers' core without Reflection, `fromString()`/`fromBytes()` dispatch once on the version and skip the redundant wrapper check for the final in-tree classes, `uuid3()`/`uuid5()` parse a string namespace directly under the default codec, `isValid()` skips wrapper stripping for 36-byte input, and `Type\Hexadecimal`/`Type\Integer` validate with `strspn` instead of PCRE. On a Neoverse-N1, `equals()` against a COMB-codec wrapper drops from 973 to 101 ns, `uuid5()` with a string namespace from 1,732 to 800 ns, `fromBytes()->toString()` from 1,033 to 620 ns, and `isValid()` from 743 to 524 ns. Every shortcut is keyed on the final in-tree classes by name, so user subclasses behave exactly as before.
- Compat UUID objects no longer keep their own canonical-string cache (the native core already caches it), which shrinks each wrapper from 112 to 96 bytes. As a side effect, `==` between two wrappers of the same UUID no longer turns `false` after one of them has been stringified, and `var_dump()` shows two properties instead of three. `serialize()` output is unchanged.
### Fixed
- UUID object resolution now ignores incompatible optional `getCore()` / `getBytes()` signatures, honors compatible supertypes and nested DNF declarations, and resolves foreign compatibility namespaces independently of the active presentation codec.
- Custom time and random-generator paths now validate node / clock-sequence inputs and preserve native UUIDv7 `DateTimeInterface` timestamp semantics without 32-bit millisecond overflow.

## [0.7.0] - 2026-09-03

### Fixed
- Compat `Guid\Guid::unserialize()` restored through the process-global factory codec, so under a `GuidStringCodec` factory the network-order payload `serialize()` wrote was byte-swapped on restore, silently yielding a different identifier. Restore now parses natively and attaches the codec for presentation only.
- Compat `AbstractUuid::unserialize()` legacy-text payloads (pre-0.5.0 output) went through the factory codec as well: under a COMB codec the restored core identity was field-reordered while the presentation text masked it. Both payload shapes now parse natively; the presentation codec is still re-attached.
- Compat `UuidFactory::uuid2()` rejects a `$localDomain` outside 0..255 with `InvalidArgumentException` (`'localDomain must be 0..255 (PERSON=0, GROUP=1, ORG=2)'`), checked at the top of the method so both the default and custom-generator paths agree. Previously the custom path wrapped silently (`& 0xff`): domain 256 minted as 0, -1 as 255.
- Compat `uuid2()` with no `$localIdentifier` now fills from the process ids (`posix_getuid()` / `posix_getgid()`, `getmyuid()` / `getmygid()` fallback) and throws on Windows instead of a silent 0, matching the C core. Previously the compat factory used the script-owner ids while the core used the process ids, so the same call minted different DCE UUIDs on each layer.
- Compat `AbstractUuid::getInteger()` derives from the network-order core regardless of codec, so `fromInteger(getInteger())` round-trips under the COMB codecs. Previously it followed the presentation-permuted `getHex()`, silently returning a different UUID.
- Compat `UuidFactory::fromHexadecimal()` throws `InvalidUuidStringException` instead of base `InvalidArgumentException` on malformed input, agreeing with the core: exact-class catches now work on both paths, broader catches are unaffected.
- Compat `compareTo()` accepts objects only: scalars, garbage strings, and valid strings all throw `InvalidArgumentException` (never the `InvalidUuidString` child) instead of falling back to `strcmp()` over the codec-shaped text, where the same scalar threw or compared depending on global codec state.
- Compat `uuid7()` with a custom random generator lays out the millisecond timestamp plus 10 custom bytes directly, making no core monotonic call. Previously it minted from the monotonic generator (burning a slot) and then substituted uncorrelated bytes, so the emitted UUID could sort below an earlier same-tick UUID.

### Changed
- The tolerant parser and the compat validators accept the composed wrapper forms `{urn:uuid:...}` and `urn:uuid:{...}`; previously each wrapper worked alone but their composition was rejected.
- Compat `UuidInterface` no longer requires `getCore()`, so third-party Ramsey implementations and doubles can satisfy the interface. `UuidFactory` namespace arguments resolve through `getCore()` when present, falling back to `toString()` parsing with an `InvalidArgumentException` guard; the public `uuid3()` / `uuid5()` signatures are unchanged (`UuidInterface|string`). `getCore()` stays on `AbstractUuid` and `Guid\Guid`.
- Compat `equals()` widens to `mixed`: canonical and tolerant strings delegate to the core byte comparison, while scalars, null, and garbage strings return false instead of throwing `TypeError`.
- Compat validators now carry a real lax/strict distinction: `GenericValidator` enforces the version nibble (1-8) and the variant nibble (8/9/a/b), with the nil UUID explicitly exempt; `NonstandardValidator` stays shape-only with no nibble constraints. Both keep the `urn:uuid:` / `{...}` wrapper stripping, and `getPattern()` documents the inner canonical grammar (wrappers accepted by `validate()` are not in the pattern).
- CI pins PIE to 1.4.10 with a SHA256 check instead of executing the mutable `latest` URL, and every workflow job carries `timeout-minutes: 25` instead of the 6-hour runner ceiling.

## [0.6.0] - 2026-07-26

### Changed
- The compat layer now derives every identity form from `toString()`, as `ramsey/uuid` does: `getUrn()` is `'urn:uuid:' . toString()`, `getHex()` is `toString()` without the hyphens, `getInteger()` follows `getHex()`, and `equals()` / `compareTo()` compare `toString()`. Under the default codec `toString()` is the core's own canonical form, so nothing changes for callers who never set a codec. Under `TimestampFirstCombCodec` or `TimestampLastCombCodec`, which reshape the text, these forms now follow the COMB text instead of the network-order core.
- `GuidStringCodec` reshapes the byte array only. A GUID's string form is the same text as the RFC one (`.NET`'s `Guid.ToString()` and `Guid.ToByteArray()` disagree on purpose), so `encode()` / `decode()` are canonical and `encodeBinary()` / `decodeBytes()` carry the mixed-endian swap. `Guid\Guid::toString()` returns the canonical text and now agrees with its own `getUrn()`. `$factory->fromBytes()` under this codec reads GUID-ordered bytes, matching what `getBytes()` emits; pass canonical text to `fromString()` for network-order input.

  This GUID behavior deliberately departs from `ramsey/uuid` 4.9.2, whose Guid feature set validates the version nibble at its post-swap position: over 400 `$guidFactory->uuid4()` calls, ramsey threw 190 times ("The byte string received does not contain a valid version") and emitted a wrong version nibble in the text 184 more, leaving 26 clean. The same loop here returns 400 usable v4 GUIDs.

## [0.5.0] - 2026-07-26

### Added
- `FastUuid\UuidValueInterface` carries the full value surface (`toString()`, `getBytes()`, `getFields()`, …); `FastUuid\UuidInterface` stays the bare marker. `FastUuid\Exception\UuidExceptionInterface` lets one `catch` cover every exception the extension throws.
- `FastUuid\Compat\UuidFactoryInterface`, and `UuidFactory` / `GenericValidator` are no longer `final`, so an application can subclass or replace them. `Uuid::setFactory()` accepts any `UuidFactoryInterface`; `uuid7()`, `uuid8()`, and `fromHexadecimal()` throw `UnsupportedOperationException` when the installed factory does not implement them (ramsey parity).
- Compat `Nonstandard\Fields`, the `Type\TypeInterface` / `Type\NumberInterface` value-object interfaces, and `\Serializable` on `UuidInterface` and `Rfc4122\FieldsInterface`, mirroring the ramsey shapes. `Guid\Guid` now implements `UuidInterface`.

### Changed
- `uuid_v7_batch()` and `uuid_v7_bin_batch()` read the clock once per call instead of once per UUID: about 2.6x faster per UUID (aarch64, release build). Every UUID in one call now carries the batch-start millisecond, so `getDateTime()` on the tail of a large batch can trail the wall clock by the batch duration (a 100,000 batch takes ~8 ms). Values stay unique, sorted, and monotonic against the next single call.
- `uuid_v4_batch()` and `uuid_v4_bin_batch()` draw CSPRNG bytes for 64 UUIDs per call instead of 16 bytes per UUID: 7.7% and 6.4% faster per UUID (aarch64, release build).
- The `node` and `localIdentifier` arguments are declared as unions in the parameter parser, so a wrong type now raises `TypeError` instead of `FastUuid\Exception\InvalidArgumentException`, and weak mode coerces `true` / `1.0` to an int before the range check.
- `uuid3()` and `uuid5()` reject a `$name` longer than 16 MiB.
- Compat `Rfc4122\Fields` validates the RFC variant and version in its constructor.
- Compat `serialize()` persists 16 raw network-order bytes instead of canonical text, so the payload no longer depends on the process-global factory codec. `unserialize()` still accepts the older text payloads.
- Compat `UuidFactory::fromHexadecimal()` and `fromInteger()` no longer route through the configured codec, reversing part of the 0.4.0 change: a hexadecimal or integer identity is always the network-order value, while the codec keeps reshaping `toString()` and `getBytes()`.
- A custom `RandomGeneratorInterface` now feeds compat `uuid7()`, and a custom `TimeGeneratorInterface` now feeds compat `uuid2()`.
- `Internal\ConstructionToken::Trusted` no longer skips the wrapper-class check, so every compat wrapper validates its core on construction. The check is one `getVersion()` call and a class-name comparison, but it runs on every wrapper, and construction is about a third slower than 0.4.0 (aarch64, release: `UuidFactory::fromBytes()` 1.81M to 1.21M ops/s).

### Fixed
- Compat `unserialize()` dropped the presentation codec, so `getBytes()` and `toString()` silently changed representation across a serialize round trip: a value written with `OrderedTimeCodec` read back in network byte order, which does not match the column it came from. The active factory codec is re-attached on restore.
- Procedural `uuid_v3()`, `uuid_v3_bin()`, `uuid_v5()`, and `uuid_v5_bin()` formatted an unwritten stack buffer when the name-length cap threw. The exception surfaced correctly, but the discarded return value was built from uninitialized bytes.
- A forked child wipes the inherited CSPRNG buffer and xoshiro seed rather than only marking them stale, so a memory disclosure in the child cannot recover the parent's remaining random bytes.
- Compat `Nonstandard\Uuid::getVersion()` returns null, agreeing with its `Fields`.
- Compat `Fields::getTimestamp()` no longer throws for versions that carry no timestamp; it returns the assembled field, as ramsey does.
- Compat `StringCodec` throws `InvalidUuidStringException` rather than `InvalidArgumentException` for a malformed UUID string.

## [0.4.0] - 2026-07-09

### Added
- Compat `Rfc4122\UuidV6::fromUuidV1()` / `toUuidV1()` and `Rfc4122\UuidV2::getLocalDomainName()`, plus the ramsey variant/version constants (`RFC_4122`, `UUID_TYPE_*`, `DCE_DOMAIN_NAMES`) on the `FastUuid\Compat\Uuid` facade.
- Windows release binaries now run the PHPT suite before upload (`release-windows.yml`), and CI tests PHP 8.6. An `nm` guard fails the Linux build if libgcc's `__cpu_model` symbol is linked in.
- Compat `Uuid::uuid7()` accepts an `int` unix-millisecond timestamp as well as a `DateTimeInterface`, matching the core object API.
- Custom node providers now feed the compat `uuid1()`, `uuid2()`, `uuid6()`, and `fromDateTime()` factories when no explicit node is passed.

### Changed
- `FastUuid\Exception\UnsupportedOperationException` now extends `\LogicException` instead of `\RuntimeException`, matching `ramsey/uuid` 4.x. Code that catches `\RuntimeException` for this exception must catch `\LogicException` or the class itself instead.
- SSSE3 detection uses a direct CPUID probe instead of `__builtin_cpu_supports()`, removing the libgcc `__cpu_model` dependency that broke `-shared` links under some toolchains (e.g. `zig cc`).
- Compat `Type\Hexadecimal` accepts a case-insensitive `0x`/`0X` prefix and any `Stringable`; `Type\Integer` accepts a leading `+` and whole floats. Both gained `__serialize()`/`__unserialize()`.
- `getVariant()` now returns `int` instead of `?int` on both the core `FastUuid\Uuid` and the compat `UuidInterface`; it never returned null.
- `getDateTime()` and `getTimestampMillis()` now throw `UnsupportedOperationException` for non-time-based versions and non-RFC variants instead of decoding a meaningless timestamp; the compat `Fields::getTimestamp()` mirrors this.
- Compat `UuidInterface::compareTo()` accepts `mixed` (a UUID object, canonical string, or `Stringable`), not only another `UuidInterface`.
- Compat factory decode methods honor the active codec: `fromString()`, `fromBytes()`, `fromHexadecimal()`, and `fromInteger()` route through the configured codec, so `GuidStringCodec` reads mixed-endian input.
- `uuid_to_bin()` throws `InvalidUuidStringException` instead of `InvalidArgumentException` on an unparseable UUID, matching `Uuid::fromString()`.
- `Uuid::fromString()` no longer echoes the rejected input in its exception message.

### Fixed
- Compat `UuidFactory::fromHexadecimal()` accepted hyphenated, URN, and braced strings (a regression from routing through the string codec). It now requires exactly 32 hex characters, matching the core `fromHexadecimal()` and ramsey.
- `getDateTime()` / `uuid7(DateTimeInterface)` / `fromDateTime()` on a `DateTime` subclass that overrides `format('u')` no longer silently shift the encoded timestamp: the microsecond field must be exactly six digits, so out-of-range, negative, or non-numeric values are rejected instead of coerced.
- The compat `GenericValidator` / `NonstandardValidator` reject over-long input before copying it, avoiding an out-of-memory fatal on a multi-megabyte `urn:uuid:` string.
- Live-clock generation (`uuid1`/`uuid6`/`uuid7` and `uuid2` with no explicit time) throws instead of emitting a wrapped timestamp when `clock_gettime()` fails, the system clock predates 1970, or the nanosecond counter would overflow (~year 2554).
- `pthread_atfork()` registration failure no longer latches the "registered" flag, so a later module init can retry the fork-safety setup.
- `Uuid::fromInteger()` rejects non-canonical (leading-zero) and out-of-range (>128-bit) decimal strings instead of silently wrapping.
- `uuid2()` rejects a non-canonical or out-of-range string `localIdentifier` instead of truncating it.
- Batch generators are capped at 100,000 UUIDs per call and `fast_uuid_random_bytes()` at 16 MiB, so an oversized request throws instead of exhausting memory.
- Compat `StringCodec` rejects UUID strings with misplaced hyphens (e.g. `0011223344-5546778899-aabbccddeeff`) that the previous `str_replace`-based decoder accepted.
- Compat `GenericValidator` and `NonstandardValidator` strip only a leading `urn:uuid:` prefix and matching braces, rejecting malformed wrappers like `urn:<uuid>` and `{urn:uuid:<uuid>}`.

## [0.3.0] - 2026-07-03

### Added
- Procedural binary generators that return the raw 16-byte value with no canonical formatting: `uuid_v1_bin()`, `uuid_v3_bin()`, `uuid_v4_bin()`, `uuid_v4_fast_bin()`, `uuid_v5_bin()`, `uuid_v6_bin()`, `uuid_v7_bin()`, `uuid_v7_at_bin()`, and `uuid_v8_bin()`. Store UUIDs in a `BINARY(16)` column or write them to a wire format without a string round-trip.
- Bulk generators that build many UUIDs in one call: `uuid_v4_batch($n)` and `uuid_v7_batch($n)` return an array of canonical strings; `uuid_v4_bin_batch($n)` and `uuid_v7_bin_batch($n)` return an array of raw 16-byte strings. They amortize the per-call overhead across the batch (roughly +15% to +47% per UUID at a batch of 100), and v7 batches stay monotonic within the call.
- `var_dump()` on a `FastUuid\Uuid` now shows the value as a virtual `uuid` property, and `var_export()` emits `FastUuid\Uuid::__set_state(['uuid' => ...])` that rebuilds the object (previously the export was empty and fatal to re-evaluate).
- Test coverage for previously untested surfaces: the v8 success path (core, procedural, compat mapping), procedural `uuid_v3()`/`uuid_v5()`, `getVariant()` Microsoft/future branches, `fromInteger()` rejection (out-of-range and non-numeric), right-length/bad-content and embedded-NUL parser rejections, the default compat node/time providers, and ramsey-parity vectors for the compat codecs and `Fields`. The binary and batch generators and the compat validator fast paths add their own tests.

### Changed
- Canonical UUID parsing runs about twice as fast: a 256-entry nibble lookup table and an unrolled 16-byte decode replace the per-character branch. This speeds `uuid_to_bin()`, `Uuid::fromString()`, `Uuid::isValid()`, and the namespace argument of `uuid3()`/`uuid5()`.
- The parser now requires hyphens at the four canonical separator positions and rejects inputs that use other separators, such as `a1b2c3d4_e5f6_4718_893a_4b5c6d7e8f90`. The old decoder skipped those positions without checking, so it accepted such strings; the stricter form matches RFC 9562 and ramsey/uuid.
- The compat `GenericValidator` and `NonstandardValidator` validate through a length-and-position check plus the C `Uuid::isValid()` instead of a PCRE match, so `ramsey/uuid`-compatible validation is faster.

### Fixed
- `ramsey/uuid` compat layer: `Fields::getTimestamp()` truncated v1/v6 timestamps on 32-bit PHP (a 48-bit `hexdec()` became a float, then the bit-shifts dropped precision). It now rebuilds the value as a hex string, exact on 32- and 64-bit.
- Compat `TimestampFirstCombCodec` used a byte rotation instead of ramsey's first-6/last-6 swap, so COMBs written by ramsey/uuid decoded to a *different* UUID (and vice versa). The layout now matches ramsey; COMB columns interop correctly.
- Compat `Fields::getTimestamp()` had no v2 branch: a DCE UUID's 32-bit local identifier leaked into the low timestamp bits. It now zeroes them, matching ramsey and the C decoder.
- Compat `Fields::getVersion()` now returns `null` for non-RFC variants, mirroring the 0.2.2 C-layer fix that had not been applied to the compat side.
- Compat `Fields::getClockSeq()` returns `ffff` for the max UUID (ramsey parity; previously the variant mask clipped it to `3fff`).
- Compat `Fields::getTimestamp()` zero-pads the v7 value to 15 hex digits (60 bits), matching ramsey's string form.
- Compat `UuidV2::getLocalIdentifier()` returned a negative value on 32-bit PHP for identifiers >= 2^31 (`unpack('N')` signedness); now formatted through `%u`.
- Compat `OrderedTimeCodec::decodeBytes()` now throws `UnsupportedOperationException` when the restored bytes are not a version-1 UUID (ramsey parity; previously mis-ordered input silently produced a plausible wrong UUID).
- `equals()`/`compareTo()` on the C extension now accept any `Stringable` UUID object (including compat wrappers), and compat `equals()` accepts a raw `\FastUuid\Uuid`; previously the package's own two object layers reported `false`/"Not comparable" for identical bytes.
- Compat `UuidFactory`: a custom `TimeGeneratorInterface` is now honored by `uuid6()` (v1 bytes reordered per RFC 9562), and the factory forces the version/variant nibbles on generator output (`uuid1()`/`uuid6()`), so generators ported from ramsey (whose contract leaves the nibbles to the factory) work unchanged.
- `uuid2()` with a null `localIdentifier` now throws on Windows instead of silently embedding identifier 0 (indistinguishable from uid 0); there is no POSIX uid/gid to fall back to there.
- Compat `Type\Hexadecimal`/`Type\Integer` validation regexes no longer accept a trailing newline (`/D` modifier; hardening beyond ramsey, which shares the unanchored pattern).
- `compat/composer.json` still required PHP >= 8.3; lowered to the project floor of 8.1.
- The ZTS `pthread_atfork` child handler now no-ops for a `fork()` issued from a native thread that never entered PHP, instead of resolving module globals off a missing TSRM cache.

## [0.2.2] - 2026-06-11

### Fixed

- `getVersion()` now returns `null` for UUIDs whose variant bits are not RFC 4122
  (`10x`), matching ramsey/uuid. Previously it read the version nibble
  unconditionally and returned a meaningless value for NCS/Microsoft/future-variant
  UUIDs.
- `getDateTime()` no longer overflows for far-future v7 timestamps that exceed
  `zend_long`'s range on 32-bit PHP; it falls back to string-based
  `DateTimeImmutable` construction in that case.
- `getTimestampMillis()` throws `FastUuid\Exception\UnsupportedOperationException`
  on 32-bit builds when the millisecond value can't be represented as a platform
  integer, instead of silently returning a truncated value.

## [0.2.1] - 2026-06-06

### Fixed

- Windows 32-bit (x86) builds for PHP 8.1 and 8.2 now link. The high-resolution
  wall clock (`GetSystemTimePreciseAsFileTime`) is resolved at runtime via
  `GetProcAddress` instead of import-linked, because the x86 import library in
  the 8.1/8.2 Windows build SDK omits the symbol (`LNK2019`). Pre-Win8 hosts
  fall back to `GetSystemTimeAsFileTime`. 0.2.0 attached no Windows DLLs for any
  version because the x86 8.1/8.2 link failure blocked the upload step.

## [0.2.0] - 2026-06-06

### Added

- PHP 8.1 and 8.2 support (lowered the minimum from 8.3).
- ARM64 builds now use a NEON table-lookup hex formatter for UUID string output,
  matching the existing SSSE3 fast path on x86-64.

### Fixed

- Direct `$uuid->__unserialize([0 => $bytes])` on an already-stringified object
  now invalidates the cached canonical string, so the string accessors
  (`toString`/`__toString`/`getHex`/`getUrn`/`jsonSerialize`) and the byte
  accessors agree after re-init. The normal `unserialize()` path was never
  affected.

## [0.1.2] - 2026-06-01

### Fixed

- Windows builds now compile under MSVC. The wall clock uses
  `GetSystemTimePreciseAsFileTime` (100ns resolution) instead of POSIX
  `clock_gettime`, and the cast handler returns `zend_result` to match its
  signature. 0.1.0 and 0.1.1 attached no Windows DLLs because the MSVC build
  failed; this release ships them.

## [0.1.1] - 2026-06-01

### Fixed

- Windows builds: added the `config.w32` that `php-windows-builder` needs, so
  the prebuilt Windows DLLs (8.3/8.4/8.5 x x86/x64 x NTS/TS) now attach to the
  release. 0.1.0 shipped Linux and macOS binaries only.

## [0.1.0] - 2026-06-01

### Added

- Initial release: RFC 9562 / RFC 4122 UUID generation as a pure-C PHP extension
  (no libuuid, no C++, no external dependencies).
- Generate every version: v1, v2 (DCE Security), v3, v4, v5, v6, v7, v8, plus the
  nil and max UUIDs.
- A `ramsey/uuid`-shaped object API (`FastUuid\Uuid`) and procedural fast-path
  functions (`uuid_v1()`, `uuid_v4()`, `uuid_v7()`, `uuid_to_bin()`, ...) that
  return a string with no object allocation.
- UUIDv7 carries sub-millisecond precision (RFC 9562 §6.2 Method 3: the sub-ms
  fraction is encoded in `rand_a`) plus a per-process monotonic counter, so v7s
  generated within the same millisecond still sort in time order.
- Integer-millisecond v7 API that skips DateTime entirely: `uuid_v7_at(int
  $unixMillis)`, `Uuid::uuid7(int)`, and `getTimestampMillis(): int`.
- `to*()` converter aliases (`toBytes`, `toHexadecimal`, `toUrn`, `toInteger`)
  matching the `get*`->`to*` naming of `ramsey/identifier`.
- A batched, fork-safe CSPRNG (amortizes `getrandom()` across many UUIDs), an
  SSSE3 hex formatter on x86-64, and a tolerant parser (canonical, `urn:uuid:`,
  braced, bare 32-hex, any case).
- Out-of-range factory inputs (timestamp, node, clock sequence, DCE domain) throw
  `FastUuid\Exception\InvalidArgumentException` instead of silently truncating.
- `FastUuid\Compat`, a pure-PHP companion that mirrors the `ramsey/uuid` API
  (`UuidFactory`, per-version `Rfc4122\*` classes, `Type\*`, codecs, providers,
  validators) on top of the C core.
- Prebuilt release binaries for Windows (8.3/8.4/8.5 x x86/x64 x NTS/TS) and
  Linux glibc x86_64/arm64 + macOS arm64 (8.4/8.5), with a PIE source-build
  fallback for other targets.

[Unreleased]: https://github.com/iliaal/fast_uuid/compare/0.11.0...HEAD
[0.11.0]: https://github.com/iliaal/fast_uuid/releases/tag/0.11.0
[0.10.0]: https://github.com/iliaal/fast_uuid/releases/tag/0.10.0
[0.9.0]: https://github.com/iliaal/fast_uuid/releases/tag/0.9.0
[0.8.2]: https://github.com/iliaal/fast_uuid/releases/tag/0.8.2
[0.8.1]: https://github.com/iliaal/fast_uuid/releases/tag/0.8.1
[0.8.0]: https://github.com/iliaal/fast_uuid/compare/0.7.0...0.8.0
[0.7.0]: https://github.com/iliaal/fast_uuid/compare/0.6.0...0.7.0
[0.6.0]: https://github.com/iliaal/fast_uuid/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/iliaal/fast_uuid/compare/0.4.0...0.5.0
[0.4.0]: https://github.com/iliaal/fast_uuid/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/iliaal/fast_uuid/compare/0.2.2...0.3.0
[0.2.2]: https://github.com/iliaal/fast_uuid/compare/0.2.1...0.2.2
[0.2.1]: https://github.com/iliaal/fast_uuid/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/iliaal/fast_uuid/compare/0.1.2...0.2.0
[0.1.2]: https://github.com/iliaal/fast_uuid/compare/0.1.1...0.1.2
[0.1.1]: https://github.com/iliaal/fast_uuid/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/iliaal/fast_uuid/releases/tag/0.1.0
