# Filesystem

## Introduction

The Filesystem component provides a uniform interface for reading, writing, and
managing files across local disk, AWS S3, and in-memory storage. All backends
are built on [Flysystem](https://flysystem.thephpleague.com/). A null
implementation is included for testing.

## The Filesystem Contract

`Valkyrja\Filesystem\Manager\Contract\FilesystemContract` is the complete file operation
interface:

```php
// Existence and reading
public function exists(string $path): bool;
public function read(string $path): string;

// Write a file that does not exist
public function write(string $path, string $contents): bool;
public function writeStream(string $path, $resource): bool;

// Update a file that exists
public function update(string $path, string $contents): bool;
public function updateStream(string $path, $resource): bool;

// Write or update
public function put(string $path, string $contents): bool;
public function putStream(string $path, $resource): bool;

// File management
public function rename(string $path, string $newPath): bool;
public function copy(string $path, string $newPath): bool;
public function delete(string $path): bool;

// Metadata
public function metadata(string $path): array;
public function mimetype(string $path): string;
public function size(string $path): int;
public function timestamp(string $path): int;

// Visibility
public function visibility(string $path): Visibility;
public function setVisibility(string $path, Visibility $visibility): bool;
public function setVisibilityPublic(string $path): bool;
public function setVisibilityPrivate(string $path): bool;

// Directories
public function createDir(string $path): bool;
public function deleteDir(string $path): bool;
public function listContents(string $directory = '', bool $recursive = false): array;
```

## Existing and Missing Files

The three write operations differ in what they expect at the path. Each stream
form follows the same rule.

| Operation | The path holds a file           | The path holds no file |
| :-------- | :------------------------------ | :--------------------- |
| `write`   | Returns `false`, keeps the file | Creates the file       |
| `update`  | Replaces the contents           | Returns `false`        |
| `put`     | Replaces the contents           | Creates the file       |

Check the result of `write` and `update`, because `false` is the only sign that
this rule stopped the call:

```php
if (! $filesystem->write('report.txt', $contents)) {
    // The path holds a file already.
}
```

Two writers can both find that the path holds no file, so `write` is not a lock.

`exists` is `true` for a file only, and never for a directory. `copy` and `delete`
return `false` when the path holds no file, and `deleteDir` returns `false` when it
holds no directory. `rename` and the three visibility setters return `false` when the
path holds nothing. `deleteDir` never removes the root.

The new path decides whether `rename` and `copy` go:

| The new path holds | A file             | A directory                               |
| :----------------- | :----------------- | :---------------------------------------- |
| Nothing            | Goes               | `rename` goes, and `copy` returns `false` |
| A file             | Replaces that file | Returns `false`                           |
| A directory        | Returns `false`    | Returns `false`                           |
| The item itself    | Returns `false`    | Returns `false`                           |

They never move a file or a directory into a directory, as the `mv` and `cp` commands do.

A file and a directory never have the same path, and no path goes through a file. When
`report.txt` is a file, `write`, `put`, `rename`, `copy`, and `createDir` return `false`
for `report.txt/copy.txt`. A write also returns `false` for the path of a directory.

A copy has the time of the copy. A rename keeps the time, except on S3, where the file
gets the time of the move.

`rename` of a directory moves everything under it. A visibility change of a
directory changes the directory itself, and each file in it keeps its own. S3 has no
visibility for a directory, so the visibility setters of `S3FlysystemFilesystem` return
`false` for one. See [Renaming a Directory on S3](#renaming-a-directory-on-s3) for
`rename`.

A directory stays after its last file goes. On S3 it stays only when `createDir` made it,
because S3 has no directories. `createDir` stores an empty object there for each directory
of the path.

`listContents` returns an empty list for a missing directory and for a file. Each entry
has a `path` and a `type`, which is `file` or `dir`.

`metadata`, `mimetype`, `size`, `timestamp`, and `visibility` throw an exception
when the path holds no file. `visibility` also takes a directory, except on S3.
`metadata` returns the `mimetype`, the `size`, and the
`visibility`.

When the type of a file is unknown, the `mimetype` in `metadata` is `null` in the
Flysystem implementations, and `mimetype` itself throws. `InMemoryFilesystem` returns
an empty string from both for a file that it wrote.

On S3, each check is a request. A write to a new path asks for the path itself, and for
each directory above it.

These rules do not cover `NullFilesystem`, which holds no file.

### Renaming a Directory on S3

S3 has no directories. A directory is the start of the key of each object under it,
so `rename` copies every object to its new key, and then deletes every original. Each
object keeps its metadata. It also keeps its visibility, unless `flysystemS3Options`
holds an `ACL`. S3 gives each copy the default storage class, unless the options hold
a `StorageClass`. The settings of a `Filesystem` that your application constructs itself
do not apply to these copies.

S3 lets another program give a file and a directory the same path. `rename` then moves
only the file.

The time and the cost grow with the number of objects, because S3 receives several
requests for each one. The credentials must allow a list of the bucket, and a read, a
write, and a delete of the objects. They must also allow a read and a write of the
access control list and of the tags of each object.

Warning: the rename is not atomic, and it can lose data when another process writes to
either directory or renames it at the same time. A change to a file after its copy is
lost, and the rename still returns `true`. Hold a lock for the whole rename, in each
process that writes to the directories.

A failed copy or delete throws `UnableToMoveFile`. The previous exception tells what
to do:

- **`UnableToCopyFile`** — no original is deleted. The rename deletes the copies that
  it made, unless an original is gone or cannot be checked, or S3 refuses the delete.
- **`UnableToDeleteFile`** — the new path holds every object, and the old path still
  holds some of them. Under the same lock, delete the old directory. Do this only when
  no file has the same path as the directory:

```php
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;

try {
    $filesystem->rename('reports', 'archive');
} catch (UnableToMoveFile $exception) {
    if (! $exception->getPrevious() instanceof UnableToDeleteFile) {
        throw $exception;
    }

    $filesystem->deleteDir('reports');
}
```

A request that fails before the first copy throws another `FilesystemException`, and
nothing changes. When the key of an object under the directory ends with two slashes,
the rename throws `UnableToMoveFile` with no previous exception, and nothing changes.

A process that stops during the copies leaves its copies at the new path. While copies
are there, the next rename returns `false`. Delete them only when the old path still
holds every object.

## Visibility

File visibility is represented by the `Valkyrja\Filesystem\Enum\Visibility`
enum:

| Case      | Value       |
| :-------- | :---------- |
| `PUBLIC`  | `'public'`  |
| `PRIVATE` | `'private'` |

## Implementations

| Class                      | Description                                             |
| :------------------------- | :------------------------------------------------------ |
| `LocalFlysystemFilesystem` | Local filesystem via Flysystem `LocalFilesystemAdapter` |
| `S3FlysystemFilesystem`    | AWS S3 via Flysystem `AwsS3V3Adapter`                   |
| `InMemoryFilesystem`       | In-memory storage; useful for testing                   |
| `NullFilesystem`           | No-op; all operations succeed silently                  |

The active implementation is resolved from the container as
`FilesystemContract`. Configure the defaults through `FilesystemConfigContract`.

## Configuration

The component reads four config contracts. Your application config class
implements only the contracts for the adapters that it uses. Each adapter
contract prefixes its properties with the adapter name, so one class can
implement several of them at once.

### `FilesystemConfigContract`

| Property            | Default                      | Description                                  |
| :------------------ | :--------------------------- | :------------------------------------------- |
| `defaultFilesystem` | `FlysystemFilesystem::class` | Implementation bound to `FilesystemContract` |

### `FilesystemFlysystemConfigContract`

| Property                     | Default                           | Description                                        |
| :--------------------------- | :-------------------------------- | :------------------------------------------------- |
| `defaultFlysystemFilesystem` | `LocalFlysystemFilesystem::class` | Flysystem backend when using `FlysystemFilesystem` |

### `FilesystemFlysystemLocalConfigContract`

| Property             | Default          | Description               |
| :------------------- | :--------------- | :------------------------ |
| `flysystemLocalPath` | `'/storage/app'` | Root path for local files |

### `FilesystemFlysystemS3ConfigContract`

| Property             | Default       | Description           |
| :------------------- | :------------ | :-------------------- |
| `flysystemS3Key`     | `'s3-key'`    | AWS access key        |
| `flysystemS3Secret`  | `'s3-secret'` | AWS secret key        |
| `flysystemS3Region`  | `'us-east-1'` | AWS region            |
| `flysystemS3Version` | `'latest'`    | AWS API version       |
| `flysystemS3Bucket`  | `'s3-bucket'` | S3 bucket name        |
| `flysystemS3Prefix`  | `''`          | S3 key prefix         |
| `flysystemS3Options` | `[]`          | Additional S3 options |

## Service Registration

The Filesystem service provider registers the following singletons:

| Contract / Class                         | Description                                             |
| :--------------------------------------- | :------------------------------------------------------ |
| `FilesystemConfigContract`               | Component config                                        |
| `FilesystemFlysystemConfigContract`      | Flysystem backend config                                |
| `FilesystemFlysystemLocalConfigContract` | Local adapter config                                    |
| `FilesystemFlysystemS3ConfigContract`    | S3 adapter config                                       |
| `FilesystemContract`                     | Active filesystem (default: `LocalFlysystemFilesystem`) |
| `LocalFlysystemFilesystem`               | Local adapter implementation                            |
| `S3FlysystemFilesystem`                  | S3 adapter implementation                               |
| `InMemoryFilesystem`                     | In-memory implementation                                |
| `NullFilesystem`                         | No-op implementation                                    |
| `LocalFilesystemAdapter`                 | Flysystem local adapter instance                        |
| `AwsS3V3Adapter`                         | Flysystem S3 adapter instance                           |
