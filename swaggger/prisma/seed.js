const { PrismaClient } = require('@prisma/client');
const bcrypt = require('bcryptjs');

const prisma = new PrismaClient();

async function main() {
  console.log('🌱 Seeding database...');

  // Create Admin User
  const adminPassword = await bcrypt.hash('admin123', 10);
  const admin = await prisma.user.upsert({
    where: { email: 'admin@cuppy.com' },
    update: {},
    create: {
      name: 'Administrator',
      email: 'admin@cuppy.com',
      password: adminPassword,
      role: 'admin',
      phone: '08123456789',
    },
  });
  console.log('✅ Admin user created:', admin.email);

  // Create Demo Customer
  const customerPassword = await bcrypt.hash('customer123', 10);
  const customer = await prisma.user.upsert({
    where: { email: 'customer@demo.com' },
    update: {},
    create: {
      name: 'Demo Customer',
      email: 'customer@demo.com',
      password: customerPassword,
      role: 'customer',
      phone: '08111222333',
    },
  });
  console.log('✅ Demo customer created:', customer.email);

  // Create Categories
  const categories = [
    { name: 'Coffee', slug: 'coffee', icon: 'bx-coffee', description: 'Berbagai macam kopi pilihan', sortOrder: 1 },
    { name: 'Non-Coffee', slug: 'non_coffee', icon: 'bxs-drink', description: 'Minuman non-kopi segar', sortOrder: 2 },
    { name: 'Food', slug: 'food', icon: 'bx-food-menu', description: 'Makanan pendamping', sortOrder: 3 },
  ];

  for (const cat of categories) {
    await prisma.category.upsert({
      where: { slug: cat.slug },
      update: cat,
      create: cat,
    });
  }
  console.log('✅ Categories created');

  // Get category IDs
  const coffeeCategory = await prisma.category.findUnique({ where: { slug: 'coffee' } });
  const nonCoffeeCategory = await prisma.category.findUnique({ where: { slug: 'non_coffee' } });
  const foodCategory = await prisma.category.findUnique({ where: { slug: 'food' } });

  // Create Products
  const products = [
    // Coffee
    { name: 'Espresso', slug: 'espresso', description: 'Kopi espresso murni dengan rasa kuat', price: 18000, image: 'kopi_1.png', categoryId: coffeeCategory.id, categorySlug: 'coffee', sizes: 'S,M,L', isFeatured: true },
    { name: 'Americano', slug: 'americano', description: 'Espresso dengan air panas', price: 22000, image: 'kopi_2.png', categoryId: coffeeCategory.id, categorySlug: 'coffee', sizes: 'S,M,L', isFeatured: true },
    { name: 'Cappuccino', slug: 'cappuccino', description: 'Espresso dengan susu dan foam tebal', price: 28000, image: 'kopi_3.png', categoryId: coffeeCategory.id, categorySlug: 'coffee', sizes: 'S,M,L', isFeatured: true },
    { name: 'Caffe Latte', slug: 'caffe-latte', description: 'Espresso dengan susu steamed', price: 28000, image: 'kopi_4.png', categoryId: coffeeCategory.id, categorySlug: 'coffee', sizes: 'S,M,L', isFeatured: false },
    
    // Non-Coffee
    { name: 'Matcha Latte', slug: 'matcha-latte', description: 'Green tea latte dengan susu', price: 30000, image: 'noncoffee_1.png', categoryId: nonCoffeeCategory.id, categorySlug: 'non_coffee', sizes: 'M,L', isFeatured: true },
    { name: 'Chocolate', slug: 'chocolate', description: 'Cokelat hangat atau dingin', price: 25000, image: 'noncoffee_2.png', categoryId: nonCoffeeCategory.id, categorySlug: 'non_coffee', sizes: 'M,L', isFeatured: false },
    { name: 'Taro Latte', slug: 'taro-latte', description: 'Minuman taro dengan susu', price: 28000, image: 'noncoffee_3.png', categoryId: nonCoffeeCategory.id, categorySlug: 'non_coffee', sizes: 'M,L', isFeatured: false },
    { name: 'Red Velvet', slug: 'red-velvet', description: 'Red velvet latte premium', price: 30000, image: 'noncoffee_4.png', categoryId: nonCoffeeCategory.id, categorySlug: 'non_coffee', sizes: 'M,L', isFeatured: false },
    
    // Food
    { name: 'Croissant', slug: 'croissant', description: 'Croissant renyah dengan butter', price: 25000, image: 'food_1.png', categoryId: foodCategory.id, categorySlug: 'food', sizes: null, isFeatured: false },
    { name: 'Roti Bakar', slug: 'roti-bakar', description: 'Roti bakar dengan berbagai topping', price: 20000, image: 'food_2.png', categoryId: foodCategory.id, categorySlug: 'food', sizes: null, isFeatured: false },
    { name: 'Pancake', slug: 'pancake', description: 'Pancake lembut dengan maple syrup', price: 35000, image: 'food_3.png', categoryId: foodCategory.id, categorySlug: 'food', sizes: null, isFeatured: false },
    { name: 'French Fries', slug: 'french-fries', description: 'Kentang goreng renyah', price: 22000, image: 'food_4.png', categoryId: foodCategory.id, categorySlug: 'food', sizes: null, isFeatured: false },
  ];

  for (const product of products) {
    await prisma.product.upsert({
      where: { slug: product.slug },
      update: product,
      create: product,
    });
  }
  console.log('✅ Products created');

  // Create Tables
  for (let i = 1; i <= 10; i++) {
    const tableNumber = i.toString().padStart(2, '0');
    await prisma.cafeTable.upsert({
      where: { tableNumber },
      update: {},
      create: {
        tableNumber,
        qrCode: `TABLE-${tableNumber}-${Date.now()}`,
        capacity: i <= 4 ? 2 : i <= 8 ? 4 : 6,
        location: i <= 4 ? 'indoor' : i <= 8 ? 'outdoor' : 'vip',
      },
    });
  }
  console.log('✅ Tables created');

  // Create Settings
  const settings = [
    { key: 'cafe_name', value: 'Cuppy Coffee', type: 'string' },
    { key: 'cafe_address', value: 'Jl. Kopi Nikmat No. 123, Jakarta', type: 'string' },
    { key: 'cafe_phone', value: '021-12345678', type: 'string' },
    { key: 'tax_rate', value: '10', type: 'number' },
    { key: 'service_charge', value: '5', type: 'number' },
    { key: 'opening_hours', value: '08:00-22:00', type: 'string' },
  ];

  for (const setting of settings) {
    await prisma.setting.upsert({
      where: { key: setting.key },
      update: setting,
      create: setting,
    });
  }
  console.log('✅ Settings created');

  console.log('\n🎉 Seeding completed!');
  console.log('\n📝 Admin Login:');
  console.log('   Email: admin@cuppy.com');
  console.log('   Password: admin123');
}

main()
  .catch((e) => {
    console.error('❌ Error:', e);
    process.exit(1);
  })
  .finally(async () => {
    await prisma.$disconnect();
  });
