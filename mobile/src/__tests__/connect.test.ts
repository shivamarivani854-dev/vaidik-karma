import { serverAddress } from '@/lib/server-address';

test('the computer address can be typed loosely', () => {
  expect(serverAddress('192.168.1.5')).toBe('http://192.168.1.5:8000');
  expect(serverAddress(' 192.168.1.5:8000/ ')).toBe('http://192.168.1.5:8000');
  expect(serverAddress('http://10.0.2.2:9000')).toBe('http://10.0.2.2:9000');
  expect(serverAddress('https://demo.example.com')).toBe('https://demo.example.com');
  expect(serverAddress('hello')).toBeNull();
  expect(serverAddress('')).toBeNull();
});
