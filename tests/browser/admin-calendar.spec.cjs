const {test,expect}=require('@playwright/test');

test('admin subscription period renders two blank Persian pickers, accepts past dates and clears them', async ({page})=>{
 const errors=[];
 page.on('pageerror',error=>errors.push(error.message));
 // The admin route requires authentication. Exercise the exact shared
 // calendar controls in isolation, independent of superadmin credentials.
 await page.setContent(`<html lang="fa" dir="rtl"><body>
  <form method="get" id="admin-period">
   <input type="hidden" name="route" value="admin">
   <div class="calendar-field">
    <input type="hidden" class="iso-date" name="sub_from" value="">
    <button type="button" class="date-trigger" data-calendar data-allow-past data-clearable data-placeholder="انتخاب شروع">انتخاب شروع</button>
   </div>
   <div class="calendar-field">
    <input type="hidden" class="iso-date" name="sub_to" value="">
    <button type="button" class="date-trigger" data-calendar data-allow-past data-clearable data-placeholder="انتخاب پایان">انتخاب پایان</button>
   </div>
   <button type="submit">اعمال فیلتر</button>
  </form>
 </body></html>`);
 await page.addScriptTag({path:'public/assets/shared/js/jalali.js'});
 await page.addScriptTag({path:'public/assets/shared/js/datepicker.js'});
 const from=page.locator('.calendar-field').first();
 const to=page.locator('.calendar-field').nth(1);
 await expect(from.locator('[data-calendar]')).toContainText('انتخاب شروع');
 await expect(to.locator('[data-calendar]')).toContainText('انتخاب پایان');
 await from.locator('[data-calendar]').click();
 await expect(from.locator('.calendar-popup')).toBeVisible();
 await from.locator('[aria-label="سال"]').selectOption('1403');
 await from.locator('[aria-label="ماه"]').selectOption('10');
 await from.locator('.calendar-grid').getByRole('button',{name:'۱۲',exact:true}).click();
 await expect(from.locator('input[name="sub_from"]')).toHaveValue('2025-01-01');
 await expect(from.locator('[data-calendar]')).toContainText('۱۴۰۳/۱۰/۱۲');
 await to.locator('[data-calendar]').click();
 await to.locator('[aria-label="سال"]').selectOption('1403');
 await to.locator('[aria-label="ماه"]').selectOption('10');
 await to.locator('.calendar-grid').getByRole('button',{name:'۲۰',exact:true}).click();
 await expect(to.locator('input[name="sub_to"]')).toHaveValue('2025-01-09');
 const values=await page.locator('#admin-period').evaluate(form=>Object.fromEntries(new FormData(form)));
 expect(values).toMatchObject({route:'admin',sub_from:'2025-01-01',sub_to:'2025-01-09'});
 await to.locator('[data-calendar]').click();
 await to.locator('.calendar-clear').click();
 await expect(to.locator('input[name="sub_to"]')).toHaveValue('');
 await expect(to.locator('[data-calendar]')).toContainText('انتخاب پایان');
 expect(errors).toEqual([]);
});

test('one empty picker must not disable later initialized pickers',async({page})=>{
 await page.setContent(`<div class="calendar-field"><input class="iso-date" value=""><button data-calendar>انتخاب تاریخ</button></div>
 <div class="calendar-field"><input class="iso-date" value="2026-09-23"><button data-calendar>انتخاب تاریخ</button></div>`);
 await page.addScriptTag({path:'public/assets/shared/js/jalali.js'});
 await page.addScriptTag({path:'public/assets/shared/js/datepicker.js'});
 await expect(page.locator('[data-calendar]').nth(1)).toContainText('۱۴۰۵/۰۷/۰۱');
 await page.locator('[data-calendar]').nth(1).click();
 await expect(page.locator('.calendar-popup')).toBeVisible();
});
