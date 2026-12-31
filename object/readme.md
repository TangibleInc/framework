# Object

Create an object with dynamic properties and methods.

This is here for backward compatibility. The codebase is migrating away from using such dynamic objects, in favor of a new pattern based on feature state and actions under the namespace `tangible`.

Old way with dynamic object:

```php
$result = tangible_template()->render( $content );
$version = tangible_template_system()->version;
```

New way with namespace:

```php
use tangible\html;
use tangible\template_system;

$result = html\render( $content );
$version = template_system::$state->version;
```

With a small difference in syntax, it removes the need for a function call to access the feature.
