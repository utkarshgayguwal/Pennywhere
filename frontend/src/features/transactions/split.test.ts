import { compareSum, restOf } from './split'

test.each([
  ['1000.00', ['700'], '300.00'],
  ['1000.00', ['₹699.5', '0.45'], '300.05'],
  ['1000.00', [], '1000.00'],
  ['9999999999999.99', ['9,99,99,99,99,999.98'], '9000000000000.01'],
  ['0.03', ['0.01', '0.01'], '0.01'],
])('%s less %j leaves %s', (total, typed, rest) => {
  expect(restOf(total, typed)).toBe(rest)
})

test.each([[['1000']], [['1000.01']], [['']], [['0']], [['-5']], [['7.001']], [['abc']]])('%j leaves nothing to give', (typed) => {
  expect(restOf('1000.00', typed)).toBeNull()
})

test('entries are compared with the payment without rounding', () => {
  expect(compareSum('500.00', ['200.00', '299.99'])).toEqual({ is: 'less', by: '0.01' })
  expect(compareSum('500.00', ['200.10', '299.90'])).toEqual({ is: 'equal', by: '0.00' })
  expect(compareSum('500.00', ['200.00', '400.50'])).toEqual({ is: 'more', by: '100.50' })
})
