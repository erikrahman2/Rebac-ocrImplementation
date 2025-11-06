# Contributing to SIDALINMAS

Thank you for considering contributing to SIDALINMAS!

## Development Process

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## Code Style

This project follows:
- **PSR-12** for PHP code
- **Laravel** best practices
- **ESLint** for JavaScript

Run code formatter:
```bash
composer pint
npm run lint
```

## Testing

Always write tests for new features:

```bash
php artisan test
```

## Commit Messages

Follow conventional commits:
- `feat:` New feature
- `fix:` Bug fix
- `docs:` Documentation
- `style:` Code style
- `refactor:` Code refactoring
- `test:` Tests
- `chore:` Maintenance

Example: `feat: add OCR confidence scoring`

## Pull Request Guidelines

- Update README.md if needed
- Add tests for new features
- Ensure all tests pass
- Update documentation
- Follow existing code style

## Questions?

Contact the development team or open an issue.
