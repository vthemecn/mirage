

import dialogTools from './dialog';

export default function () {
  initMenuWidget();
  initMenuDropdown()
  initHeaderScrollBehavior();
  initUserDropdown();
  initSearchDialog();
}

/**
 * 移动端 - 下拉
 */
function initMenuWidget(){

  // 显示移动菜单
  var mobileTopMenuButton = document.querySelector('.top-nav-button.menu-button');
  if (!mobileTopMenuButton) {
    return;
  }
  // console.log('mobileMenuCloseButton', mobileMenuCloseButton);

  mobileTopMenuButton.addEventListener('click', function () {
    mobileTopMenuButton.classList.add('hidden');
    var mobileDialog = document.querySelector('.vt-menu-widget');
    mobileDialog.classList.add('show');
    document.querySelector('body').classList.add('no-scroll');
  });

  // 隐藏移动菜单
  var mobileMenuCloseButton = document.querySelector('.action-button.close');
  if (!mobileMenuCloseButton) {
    return;
  }
  // console.log('mobileMenuCloseButton ', mobileMenuCloseButton);
  mobileMenuCloseButton.addEventListener('click', function () {
    var mobileDialog = document.querySelector('.vt-menu-widget');
    mobileDialog.classList.remove('show');
    document.querySelector('body').classList.remove('no-scroll');
  });

  // 下拉菜单
  // var items = document.querySelectorAll(".header .menu-item-has-children i");
  // if(!items) return;
  
  // items.forEach(function(i){
  //   i.addEventListener('click', function(e){
  //     e.preventDefault();
  //     e.stopPropagation();
  //     if(i.parentNode.parentNode.querySelector('.child-menu')){
  //       i.parentNode.parentNode.classList.toggle('active');
  //     }
  //   });
  // });
}


/**
 * 移动端 - 向下滑动时隐藏header，向上滑动时显示header
 * 特点：
 * 1. requestAnimationFrame: scroll 把操作频率限制在屏幕刷新率内，避免掉帧，让动画更流畅
 * 2. { passive: true } 不会阻止这个事件的默认行为（比如阻止滚动）”。这让浏览器能更早地处理滚动，显著提升移动端滚动的流畅度
 * 3. ticking 标志位: 节流机制。它确保在上一帧动画执行完之前，不会重复请求下一帧，减少计算
 */
function initHeaderScrollBehavior() {
  const header = document.querySelector('[sticky] .header');
  if (!header) return;

  let lastScrollY = window.scrollY;
  let ticking = false;

  function updateHeader() {
    const currentScrollY = window.scrollY;
    
    // 向下滑动且滚动距离超过50px时隐藏
    if (currentScrollY > lastScrollY && currentScrollY > 50) {
      header.classList.add('header-hidden');
    } 
    // 向上滑动时显示
    else if (currentScrollY < lastScrollY) {
      header.classList.remove('header-hidden');
    }
    
    lastScrollY = currentScrollY;
    ticking = false;
  }

  window.addEventListener('scroll', function() {
    if (!ticking) {
      window.requestAnimationFrame(updateHeader);
      ticking = true;
    }
  }, { passive: true });
}


/**
 * 头部子菜单展开收起
 * 点击箭头切换，点击页面其他位置关闭，菜单互斥
 */
/**
 * 头部子菜单展开收起
 * - PC（支持 hover 的设备）：mouseenter 展开，mouseleave 收起
 * - 移动端（触屏）：点击箭头切换，互斥，点空白关闭
 */
function initMenuDropdown() {
  var header = document.querySelector(".header");
  if (!header) return;

  var parentItems = header.querySelectorAll(".menu-item-has-children");
  if (!parentItems.length) return;

  // 判断设备是否支持鼠标悬停
  var hoverMedia = window.matchMedia("(hover: hover) and (pointer: fine)");
  var isHoverMode = hoverMedia.matches;

  // 设备能力变化时同步（触屏笔记本、外接鼠标等场景）
  function syncMode(e) { isHoverMode = e.matches; }
  if (hoverMedia.addEventListener) {
    hoverMedia.addEventListener("change", syncMode);
  } else if (hoverMedia.addListener) {
    hoverMedia.addListener(syncMode); // 老浏览器兜底
  }

  // 关闭除 except 之外的所有已展开项
  function closeAll(except) {
    header.querySelectorAll(".menu-item-has-children.active").forEach(function (item) {
      if (item !== except) item.classList.remove("active");
    });
  }

  parentItems.forEach(function (item) {
    // ---------- PC：hover 展开 / 收起 ----------
    item.addEventListener("mouseenter", function () {
      if (!isHoverMode) return;
      closeAll(item);
      item.classList.add("active");
    });

    item.addEventListener("mouseleave", function () {
      if (!isHoverMode) return;
      item.classList.remove("active");
    });

    // ---------- 移动端：点击箭头展开 ----------
    // :scope > a > i 精确取当前层级箭头，避免误选子菜单里的 i
    var arrow = item.querySelector(":scope > a > i");
    if (!arrow) return;

    arrow.addEventListener("click", function (e) {
      if (isHoverMode) return;     // PC 交给 hover
      e.preventDefault();
      e.stopPropagation();
      var willOpen = !item.classList.contains("active");
      closeAll(item);              // 互斥
      item.classList.toggle("active", willOpen);
    });
  });

  // 点击页面其它位置关闭（移动端点空白收起）
  document.addEventListener("click", function (e) {
    header.querySelectorAll(".menu-item-has-children.active").forEach(function (item) {
      if (!item.contains(e.target)) item.classList.remove("active");
    });
  });
}


/**
 * 用户头像下拉弹窗
 * 触发按钮：.lg-action-avatar
 * 弹窗容器：.menu-user-widget
 */
function initUserDropdown() {
  const trigger  = document.querySelector('.lg-action-avatar');
  const dropdown = document.querySelector('.menu-user-widget');
  if (!trigger || !dropdown) return;

  // 只在桌面（鼠标 + 宽屏）启用；移动端直接不绑定
  if (!matchMedia('(hover: hover) and (pointer: fine) and (min-width: 769px)').matches) return;

  const CLOSE_DELAY = 220;
  let timer = null;
  const open  = () => { clearTimeout(timer); dropdown.setAttribute('open', ''); };
  const close = () => { clearTimeout(timer); dropdown.removeAttribute('open'); };
  const leave = () => { clearTimeout(timer); timer = setTimeout(close, CLOSE_DELAY); };

  trigger.addEventListener('mouseenter', open);
  trigger.addEventListener('mouseleave', leave);
  dropdown.addEventListener('mouseenter', open);   // 进面板取消延时
  dropdown.addEventListener('mouseleave', leave);
  trigger.addEventListener('click', (e) => { e.stopPropagation(); open(); });  // 触屏本兜底
  document.addEventListener('click', (e) => {
    if (!trigger.contains(e.target) && !dropdown.contains(e.target)) close();
  });
}


/**
 * 初始化搜索弹窗
 */
function initSearchDialog() {
  const dialog = document.getElementById('search-dialog');
  if (!dialog) return;
  

  // 给 dialog 元素挂上 show/showModal/close 方法，并初始化关闭按钮
  dialogTools.registerDialog(dialog);

  const input = dialog.querySelector('input[name="s"]');

  // 绑定所有搜索触发按钮
  document.querySelectorAll('.search-button').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      dialog.showModal();
      input && input.focus();
    });
  });

  // 关闭时清空输入
  dialog.querySelectorAll('.close').forEach(btn => {
    btn.addEventListener('click', () => {
      if (input) input.value = '';
    });
  });
}